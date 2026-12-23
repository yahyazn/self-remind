# Deploy IngatAja ke Wasmer

Panduan ini untuk deployment produksi dengan data siswa nyata. Konfigurasi Anybuild membangun aplikasi PHP 8.3 dan memakai MySQL. Manifest `app.yaml` mengaktifkan mode production serta menonaktifkan akun dan seeding demo.

## 1. Siapkan secret dan database

Jangan simpan secret produksi di Git atau `app.yaml`. Atur melalui mekanisme environment/secret Wasmer untuk aplikasi:

- `APP_KEY`: buat satu kali dengan `php artisan key:generate --show`, lalu simpan nilainya sebagai secret. Jangan menggantinya saat redeploy.
- `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`: isi sesuai database MySQL Wasmer. `app.yaml` meminta capability MySQL, tetapi pastikan runtime benar-benar menyediakan variabel koneksi yang dibaca Laravel.
- `APP_URL`: pastikan sesuai URL HTTPS final aplikasi.
- `ADMIN_NAME`, `ADMIN_USERNAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`: diperlukan hanya jika memakai perintah setup gabungan pada langkah 3. Gunakan password acak minimal 12 karakter dan hapus `ADMIN_PASSWORD` dari environment setelah admin dibuat.

Pertahankan `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `SHOW_DEMO_ACCOUNT=false`, dan `SEED_DEMO=false`. Jangan menyalin `.env` lokal ke deployment. Konfigurasi Anybuild menyalin `.env.example` ke `.env`, sehingga verifikasi bahwa environment dari Wasmer mengalahkan nilai lokal pada berkas itu.

## 2. Build dan deploy

Jalankan Anybuild 0.34.0 dari root repo menggunakan environment target Wasmer. Pastikan hasil deployment memakai konfigurasi PHP 8.3 dan `app.yaml` yang benar. `anybuild.exe` tidak disimpan di repo.

Langkah build di `Anybuild` memasang dependency produksi dan menyiapkan cache Laravel; langkah itu **tidak** membuat `APP_KEY`, menjalankan migrasi, atau membuat admin.

## 3. Siapkan database dan admin

Setelah secret database dan `APP_KEY` tersedia, jalankan pada runtime/console Wasmer:

```bash
php artisan about
php artisan migrate --force
php artisan ingataja:create-admin
```

Pastikan `php artisan about` menunjukkan production, debug mati, dan koneksi MySQL. Perintah pembuatan admin meminta nama, username, email, dan password secara interaktif; jika console tidak interaktif, isi `ADMIN_*` sebagai secret sementara lalu jalankan:

```bash
php artisan ingataja:deploy-setup
```

Perintah gabungan tersebut menjalankan migrasi dan membuat admin. Dengan `SEED_DEMO=false`, ia tidak membuat akun demo. Jangan jalankan `migrate:fresh`, `db:seed`, atau `DemoSeeder` pada database produksi.

## 4. Scheduler dan Web Push

Pengingat memerlukan scheduler. Atur scheduler Wasmer untuk menjalankan `php artisan schedule:run` setiap menit. Jika paket/runtime Wasmer yang dipakai tidak menyediakan scheduler, pengingat otomatis belum siap; jangan menganggap konfigurasi aplikasi saja sudah menjalankannya.

Web Push berfungsi jika VAPID key diisi sebagai secret aplikasi Wasmer:

```text
VAPID_SUBJECT=mailto:admin@domain-anda
VAPID_PUBLIC_KEY=...
VAPID_PRIVATE_KEY=...
```

Buat key satu kali dengan `php artisan webpush:vapid` di mesin lokal (jangan di-commit), lalu salin ketiga nilai ke dashboard Wasmer. Jangan mengganti key setelah klien mendaftar untuk menerima notifikasi. Setelah push ke `main`, jalankan migrasi produksi:

```bash
php artisan migrate --force
```

Migrasi `2026_12_20_000001_add_personal_ownership_to_school_data` menambahkan kepemilikan pribadi untuk tugas, kegiatan, dan jadwal pelajaran.

Migrasi `2026_12_23_000001_create_lifestyle_checklists_table` menambahkan tabel `lifestyle_checklists` untuk checklist gaya hidup klien (input admin) beserta grafik perkembangannya di sisi admin dan klien. Jalankan `php artisan migrate --force` setelah deploy agar tabel tersedia di database produksi.

Untuk scheduler, opsi yang tersedia:

- Jika runtime Wasmer mendukung cron/scheduler, jalankan `php artisan schedule:run` setiap menit.
- Alternatif tanpa scheduler: panggil endpoint cron dengan header `X-Cron-Token` (samakan dengan secret `CRON_TOKEN`):
  - `GET /internal/cron/schedule` setiap menit untuk notifikasi jadwal pelajaran.
  - `GET /internal/cron/routine` setiap menit untuk pengingat jadwal harian.
  - `GET /internal/cron/reminders` setiap jam untuk pengingat tugas dan kegiatan.
  - `GET /internal/cron/setup` hanya saat setup awal, jangan dijadwalkan rutin.

Tanpa scheduler yang berjalan, pengingat otomatis dan Web Push tidak akan terkirim meskipun konfigurasi aplikasi sudah benar.

## 5. Pemeriksaan sebelum membuka akses

- Uji login admin, hak akses admin/klien, HTTPS, dan cookie sesi.
- Uji menu **Gaya Hidup**: admin menambah checklist untuk klien, grafik tren muncul di halaman admin dan halaman klien (`/klien/gaya-hidup`) serta kartu ringkas di beranda klien.
- Pastikan login demo tidak ditampilkan. Pengaturan `SHOW_DEMO_ACCOUNT=false` dan `SEED_DEMO=false` tidak menghapus akun demo yang mungkin sudah ada; nonaktifkan atau hapus akun demo lama sebelum membuka akses.
- Siapkan backup database berkala dan uji pemulihannya sebelum menyimpan data nyata.
- Aplikasi ditujukan untuk pengguna usia 7–18 tahun. Pastikan izin yang diperlukan, pembatasan akses, retensi data, dan kebijakan privasi sudah ditetapkan sebelum memasukkan data siswa.
