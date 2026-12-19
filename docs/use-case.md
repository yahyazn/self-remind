# Use Case dan Alur Pengguna

## Aktor

1. **Admin sekolah**: mengelola seluruh data akademik dan akun klien.
2. **Klien**: melihat informasi sekolah, menandai tugas, dan menerima pengingat.
3. **Sistem**: mengirim notifikasi, menjalankan scheduler, dan memproses push subscription.

## Diagram use case

```mermaid
flowchart LR
    Admin((Admin))
    Klien((Klien))
    Sistem((Sistem))

    Login[Login username/email]
    KelolaSiswa[Kelola akun klien]
    KelolaKelas[Kelola kelas]
    KelolaMapel[Kelola mata pelajaran]
    KelolaJadwal[Kelola jadwal pelajaran]
    KelolaJadwalHarian[Kelola jadwal harian]
    KelolaTugas[Kelola tugas]
    KelolaKegiatan[Kelola kegiatan]
    KelolaPengumuman[Kelola pengumuman]
    PantauProgres[Pantau progres tugas]
    LihatJadwal[Lihat jadwal pelajaran]
    LihatJadwalHarian[Lihat jadwal harian]
    LihatTugas[Lihat dan tandai tugas]
    LihatKalender[Lihat kalender]
    LihatKegiatan[Lihat kegiatan]
    LihatNotifikasi[Lihat notifikasi]
    AktifkanPush[Aktifkan notifikasi HP]
    KirimPengingat[Kirim pengingat otomatis]
    KirimPengingatHarian[Kirim pengingat jadwal harian]
    KirimPush[Kirim Web Push]

    Admin --> Login
    Admin --> KelolaSiswa
    Admin --> KelolaKelas
    Admin --> KelolaMapel
    Admin --> KelolaJadwal
    Admin --> KelolaJadwalHarian
    Admin --> KelolaTugas
    Admin --> KelolaKegiatan
    Admin --> KelolaPengumuman
    Admin --> PantauProgres
    KelolaPengumuman --> KirimPush

    Klien --> Login
    Klien --> LihatJadwal
    Klien --> LihatJadwalHarian
    Klien --> LihatTugas
    Klien --> LihatKalender
    Klien --> LihatKegiatan
    Klien --> LihatNotifikasi
    Klien --> AktifkanPush
    AktifkanPush --> KirimPush

    Sistem --> KirimPengingat
    Sistem --> KirimPengingatHarian
    KirimPengingat --> KirimPush
    KirimPengingatHarian --> KirimPush
```

## Use case utama

### UC-01 Login

- Aktor: admin, klien.
- Alur: pengguna membuka aplikasi, mengisi username/NIS atau email dan password, sistem memeriksa kredensial serta status aktif, lalu mengarahkan ke dasbor sesuai peran.
- Alternatif: akun nonaktif ditolak; percobaan berulang dibatasi rate limit.

### UC-02 Kelola akun klien

- Aktor: admin.
- Alur: admin membuat akun dengan nama, username/NIS, email opsional, kelas, dan password awal; admin dapat mengedit, menonaktifkan, mereset password, atau menghapus akun.
- Aturan: username unik; password minimal 8 karakter; klien hanya dapat mengubah penyelesaian tugas miliknya.

### UC-03 Kelola kelas dan mata pelajaran

- Aktor: admin.
- Alur: admin menambah kelas (nama, tingkat SD/SMP/SMA, tahun ajaran) dan mata pelajaran (nama, kode, warna).
- Aturan: kelas/mapel yang masih dipakai tidak dapat dihapus.

### UC-04 Kelola jadwal

- Aktor: admin.
- Alur: admin memilih kelas, mata pelajaran, hari, jam mulai/selesai, ruang, dan guru.
- Aturan: satu kelas tidak boleh memiliki dua jadwal dengan jam mulai sama pada hari yang sama; jam selesai harus setelah jam mulai. Klien dapat menambah jadwal pelajaran pribadi dengan nama mapel bebas; jadwal pribadi hanya terlihat oleh pemilik dan admin.

### UC-05 Kelola tugas dan pantau progres

- Aktor: admin.
- Alur: admin membuat tugas untuk kelas tertentu dengan tenggat; halaman progres menampilkan klien yang sudah dan belum menyelesaikan.
- Aturan: tugas kelas hanya terlihat oleh klien di kelas tujuan. Klien dapat membuat tugas pribadi; tugas pribadi hanya terlihat oleh pemilik dan admin, dan hanya pemilik yang dapat menandai selesai. Admin dapat melihat, mengedit, dan menghapus data pribadi tanpa mengubah pemiliknya.

### UC-06 Kelola kegiatan

- Aktor: admin.
- Alur: admin membuat kegiatan untuk semua kelas atau kelas tertentu, termasuk kategori, lokasi, waktu, dan deskripsi. Klien juga dapat mengelola kegiatan pribadi.

### UC-07 Kelola pengumuman dan kirim notifikasi

- Aktor: admin, sistem.
- Alur: admin menulis pengumuman dan memilih terbitkan sekarang. Sistem menyimpan pengumuman, mengirim notifikasi database, dan mengirim Web Push ke klien sasaran.

### UC-08 Lihat jadwal dan kalender

- Aktor: klien.
- Alur: klien membuka jadwal mingguan sesuai kelasnya atau kalender bulanan yang menggabungkan jadwal, tugas, kegiatan, dan pengumuman.

### UC-09 Tandai tugas selesai

- Aktor: klien.
- Alur: klien menekan tombol lingkaran pada tugas. Sistem mencatat `task_completions`; menekan lagi membatalkan tanda selesai.
- Aturan: klien hanya dapat menandai tugas kelasnya sendiri atau tugas pribadinya.

### UC-10 Aktifkan notifikasi HP

- Aktor: klien, sistem.
- Alur: klien menekan **Aktifkan**, memberi izin notifikasi, browser membuat push subscription, lalu aplikasi menyimpan subscription ke server. Sistem mengirim notifikasi uji coba.
- Prasyarat: HTTPS (tunnel) atau localhost, service worker didukung, VAPID key tersedia.

### UC-11 Kirim pengingat otomatis

- Aktor: sistem.
- Alur: scheduler menjalankan `ingataja:send-reminders` setiap jam. Sistem mencari tugas/kegiatan dalam rentang 24 jam ke depan, melewati tugas yang sudah selesai, membuat catatan `reminder_deliveries`, lalu mengirim notifikasi database dan Web Push.

### UC-12 Kelola jadwal harian

- Aktor: admin.
- Alur: admin membuka menu **Jadwal Harian**, memilih klien, lalu menambah atau mengubah kegiatan rutin (nama, kategori, jam mulai/selesai, dan waktu pengingat). Import awal dari Word dilakukan sekali melalui perintah `ingataja:import-daily-routine`.
- Aturan: satu klien tidak memiliki dua jadwal dengan nama dan jam mulai yang sama; jadwal nonaktif tidak mengirim pengingat.

### UC-13 Lihat jadwal harian dan terima pengingat

- Aktor: klien, sistem.
- Alur: klien membuka `/klien/jadwal-harian` untuk melihat timeline kegiatan hari ini. Scheduler menjalankan `ingataja:send-routine-reminders` setiap menit dan mengirim notifikasi 10 menit sebelum kegiatan dimulai.
- Aturan: pengingat hanya dikirim pada hari yang berlaku, untuk klien aktif, dan tidak diulang pada menit yang sama.

## Alur navigasi klien

```text
Login -> Beranda
Beranda -> Jadwal pelajaran
Beranda -> Jadwal harian -> Lihat timeline hari ini
Beranda -> Tugas -> Tandai selesai
Beranda -> Kegiatan
Beranda -> Kalender -> Pilih tanggal -> Lihat agenda
Beranda -> Notifikasi -> Buka / tandai semua dibaca
Beranda -> Aktifkan notifikasi HP
```

## Alur navigasi admin

```text
Login -> Dasbor admin
Dasbor -> Data klien -> Tambah/Edit/Nonaktifkan/Reset password/Hapus
Dasbor -> Kelas -> Tambah/Edit/Hapus
Dasbor -> Mata pelajaran -> Tambah/Edit/Hapus
Dasbor -> Jadwal pelajaran -> Tambah/Edit/Hapus
Dasbor -> Jadwal harian -> Tambah/Edit/Aktifkan/Nonaktifkan/Hapus
Dasbor -> Tugas -> Tambah/Edit/Progres/Hapus
Dasbor -> Kegiatan -> Tambah/Edit/Hapus
Dasbor -> Pengumuman -> Buat/Edit/Terbitkan/Hapus
```
