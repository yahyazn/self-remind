# Entity Relationship Diagram (ERD)

IngatAja menggunakan relasi utama berikut:

- Satu kelas memiliki banyak klien.
- Satu kelas memiliki banyak jadwal, tugas, kegiatan, dan pengumuman.
- Satu mata pelajaran dapat dipakai pada banyak jadwal dan tugas.
- Satu tugas memiliki banyak catatan penyelesaian (satu per klien).
- Satu klien memiliki banyak jadwal harian.
- Satu klien memiliki banyak entri checklist gaya hidup yang dicatat admin; setiap entri berisi satu kegiatan dengan target harian, status selesai, dan catatan.
- Notifikasi dan langganan push terhubung ke pengguna.
- `reminder_deliveries` mencegah pengingat yang sama terkirim berulang pada hari yang sama.

```mermaid
erDiagram
    SCHOOL_CLASSES ||--o{ USERS : "memiliki klien"
    SCHOOL_CLASSES ||--o{ SCHEDULES : "memiliki jadwal"
    SCHOOL_CLASSES ||--o{ TASKS : "memiliki tugas"
    SCHOOL_CLASSES ||--o{ ACTIVITIES : "memiliki kegiatan"
    SCHOOL_CLASSES ||--o{ ANNOUNCEMENTS : "memiliki pengumuman"

    SUBJECTS ||--o{ SCHEDULES : "dipakai"
    SUBJECTS ||--o{ TASKS : "dipakai"

    USERS ||--o{ TASKS : "membuat"
    USERS ||--o{ ACTIVITIES : "membuat"
    USERS ||--o{ ANNOUNCEMENTS : "membuat"
    USERS ||--o{ TASK_COMPLETIONS : "menyelesaikan"
    USERS ||--o{ PUSH_SUBSCRIPTIONS : "memiliki"
    USERS ||--o{ NOTIFICATIONS : "menerima"
    USERS ||--o{ DAILY_ROUTINES : "memiliki"
    USERS ||--o{ LIFESTYLE_CHECKLISTS : "memiliki"
    USERS ||--o{ REMINDER_DELIVERIES : "menerima"

    TASKS ||--o{ TASK_COMPLETIONS : "diselesaikan"
    TASKS ||--o{ REMINDER_DELIVERIES : "dipengingatkan"
    ACTIVITIES ||--o{ REMINDER_DELIVERIES : "dipengingatkan"
    DAILY_ROUTINES ||--o{ REMINDER_DELIVERIES : "dipengingatkan"

    SCHOOL_CLASSES {
        bigint id PK
        string name
        string level
        string academic_year
    }

    USERS {
        bigint id PK
        string name
        string username UK
        string email UK "nullable"
        string password
        string role "admin atau student"
        boolean is_active
        bigint school_class_id FK "nullable"
    }

    SUBJECTS {
        bigint id PK
        string name
        string code UK
        string color
    }

    SCHEDULES {
        bigint id PK
        bigint school_class_id FK
        bigint subject_id FK
        integer day_of_week "1-7"
        time start_time
        time end_time
        string room "nullable"
        string teacher "nullable"
        string note "nullable"
    }

    TASKS {
        bigint id PK
        bigint school_class_id FK
        bigint subject_id FK "nullable"
        bigint created_by FK "nullable"
        string title
        text description "nullable"
        datetime due_at
    }

    TASK_COMPLETIONS {
        bigint id PK
        bigint task_id FK
        bigint user_id FK
        datetime completed_at
        string note "nullable"
    }

    ACTIVITIES {
        bigint id PK
        bigint school_class_id FK "nullable, null berarti semua kelas"
        bigint created_by FK "nullable"
        string title
        text description "nullable"
        string category
        string location "nullable"
        datetime starts_at
        datetime ends_at "nullable"
        boolean is_all_day
    }

    ANNOUNCEMENTS {
        bigint id PK
        bigint school_class_id FK "nullable, null berarti semua kelas"
        bigint created_by FK "nullable"
        string title
        text body
        datetime published_at "nullable"
    }

    DAILY_ROUTINES {
        bigint id PK
        bigint user_id FK
        string title
        string category
        time start_time
        time end_time "nullable"
        json days_of_week "nullable, null berarti setiap hari"
        integer reminder_minutes_before
        boolean is_active
        integer sort_order
        string source_file "nullable"
    }
    LIFESTYLE_CHECKLISTS {
        bigint id PK
        bigint user_id FK
        date date
        string daily_target
        string activity
        boolean is_done
        text notes "nullable"
    }

    PUSH_SUBSCRIPTIONS {
        bigint id PK
        string subscribable_type
        bigint subscribable_id FK
        string endpoint UK
        string public_key "nullable"
        string auth_token "nullable"
        string content_encoding "nullable"
    }

    NOTIFICATIONS {
        uuid id PK
        string notifiable_type
        bigint notifiable_id FK
        string type
        json data
        datetime read_at "nullable"
    }

    REMINDER_DELIVERIES {
        bigint id PK
        string dedupe_key UK
        bigint user_id FK
        string type
        string related_type "nullable"
        bigint related_id "nullable"
        timestamp delivered_at
    }
```

## Catatan implementasi

- `school_class_id` pada `activities` dan `announcements` bernilai `null` untuk sasaran semua kelas.
- `daily_routines.days_of_week` bernilai `null` untuk jadwal setiap hari; jika diisi, berisi nomor hari ISO 1-7.
- `daily_routines` memiliki kombinasi unik `user_id` + `start_time` + `title` untuk mencegah duplikat hasil import.
- `task_completions` memiliki kombinasi unik `task_id` + `user_id` agar satu klien hanya punya satu catatan per tugas.
- `lifestyle_checklists` menyimpan satu entri per kegiatan: `user_id` (klien), `date`, `daily_target`, `activity`, `is_done`, dan `notes` opsional; indeks `[user_id, date]` dipakai untuk grafik tren harian.
- `push_subscriptions` adalah tabel polimorfik dari paket Web Push.
- `notifications` adalah tabel bawaan Laravel untuk notifikasi database.
- Semua foreign key utama memakai `cascadeOnDelete`, kecuali relasi pembuat data yang dibuat `nullOnDelete` sesuai migrasi.
