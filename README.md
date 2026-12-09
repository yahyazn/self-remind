# IngatAja

IngatAja adalah aplikasi web pengingat sekolah untuk klien berusia 7-18 tahun. Admin sekolah mengelola data klien, kelas, jadwal, tugas, kegiatan, pengumuman, dan jadwal harian. Klien melihat jadwal, menandai tugas selesai, mengikuti kalender, dan menerima notifikasi di HP melalui Web Push (PWA).

## Fitur utama

- Login menggunakan username/NIS atau email. Akun klien dibuat oleh admin, tanpa pendaftaran publik.
- Dua peran: admin sekolah dan klien, dengan middleware role dan akun aktif/nonaktif.
- Data kelas, mata pelajaran, jadwal mingguan, kegiatan, tugas, dan pengumuman.
- Jadwal harian berulang per klien, lengkap dengan pengingat 10 menit sebelum kegiatan.
- Dasbor klien berisi progres tugas, jadwal hari ini, kegiatan, dan pengumuman.
- Kalender bulanan yang menggabungkan jadwal, tugas, kegiatan, dan pengumuman.
- Penandaan tugas selesai/belum selesai dengan progres per kelas.
- Notifikasi dalam aplikasi dan Web Push ke HP (PWA), termasuk pengingat tugas/kegiatan/jadwal harian otomatis.
- Antarmuka responsif untuk HP, tablet, dan laptop dengan Tailwind CSS 4, Alpine.js, dan Heroicons.

## Teknologi

- Laravel 13, PHP 8.3+ (lokal 8.6), SQLite lokal, MariaDB produksi
- Blade, Tailwind CSS 4, Alpine.js, Vite
- `laravel-notification-channels/webpush` + `minishlink/web-push`
- PHPUnit

## Akun lokal dan demo

`DatabaseSeeder` hanya untuk local/testing. Seeder ini membuat kelas 7A, 8B, dan 12 SMA, lima mata pelajaran, jadwal, tugas, kegiatan, pengumuman, serta akun klien contoh kelas 12.

Username admin lokal adalah `admin` dan klien contoh adalah `anisa`. Email, nama lengkap, dan password akun klien diambil dari variabel `SEED_*` di `.env` lokal; nilai aslinya tidak disimpan di repository. Atur variabel berikut di `.env` Anda sendiri:

```dotenv
# SEED_ADMIN_PASSWORD=...
# SEED_STUDENT_PASSWORD=...
# SEED_ANNISA_NAME=...
# SEED_ANNISA_EMAIL=...
# SEED_ANNISA_PASSWORD=...
```

Di production, `DatabaseSeeder` menolak berjalan. Buat admin dengan `php artisan ingataja:create-admin`, buat akun Annisa melalui admin dengan password baru yang kuat (jangan memakai password seed lokal), lalu jalankan `DemoSeeder` untuk akun demo publik:

| Peran | Username | Password |
| --- | --- | --- |
| Klien demo | `demo` | `DemoIPE2026!` |

Akun demo berada di kelas `Demo IPE` dengan data fiktif. Halaman login hanya menampilkan kredensial akun demo; kredensial admin dan Annisa tidak ditampilkan. Setelah masa tugas, set `SHOW_DEMO_ACCOUNT=false` dan nonaktifkan akun demo.

## Menjalankan proyek

```powershell
composer install
npm.cmd install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan ingataja:import-daily-routine
php artisan db:seed --class=DemoSeeder
npm.cmd run build
php artisan serve
```

Buka `http://localhost:8000`.

Catatan lingkungan Windows:

- Gunakan `npm.cmd` atau `npx.cmd` jika PowerShell memblokir `npm.ps1`.
- Ekstensi PHP yang diperlukan: `fileinfo`, `zip`, `pdo_sqlite`, `sqlite3`; produksi MariaDB juga memerlukan `pdo_mysql`.
- Zona waktu aplikasi: `Asia/Jakarta`; locale: `id`.
- Jangan memakai `migrate:fresh` atau `migrate:fresh --seed` di production.

## Deploy gratis

Panduan utama untuk Uppcoder Spark ada di [docs/deployment-uppcoder.md](docs/deployment-uppcoder.md). Uppcoder dipilih karena gratis, tanpa kartu, serta menyediakan MariaDB, HTTPS, SSH/terminal, dan scheduler. Ringkasnya:

```bash
composer install --no-dev --optimize-autoloader --no-interaction
cp .env.uppcoder.example .env
php artisan migrate --force
php artisan ingataja:create-admin
php artisan db:seed --class=DemoSeeder --force
php artisan optimize
```

Uppcoder mengisi `APP_KEY` dan kredensial `DB_*`; jangan menimpanya dengan nilai lokal. Jika Uppcoder sudah menyalin `.env.example` lokal, timpa dengan `cp .env.uppcoder.example .env`. Pastikan `php artisan about` menunjukkan `APP_ENV=production`, debug mati, dan MariaDB. Uppcoder menjalankan `php artisan serve` dan `php artisan schedule:work`. Verifikasi scheduler lewat `php artisan schedule:list` dan log `~/log`.

Untuk alwaysdata Free, panduan alternatif ada di [docs/deployment-alwaysdata.md](docs/deployment-alwaysdata.md). Di alwaysdata, scheduler memakai cron setiap menit dengan `php artisan schedule:run`; jangan memakai `schedule:work` di paket Free.

Konfigurasi Anybuild dan manifest Wasmer tersedia di root repo. Untuk deployment Wasmer dengan data nyata, ikuti [docs/deployment-wasmer.md](docs/deployment-wasmer.md); akun demo dinonaktifkan pada `app.yaml`.

## Notifikasi HP (Web Push)

Web Push memerlukan HTTPS di HP (kecuali `localhost`). Untuk demo di Android, gunakan Cloudflare Tunnel.

1. Pastikan VAPID key sudah ada di `.env` (`VAPID_SUBJECT`, `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`).
2. Jalankan server: `php artisan serve --host=0.0.0.0 --port=8000`.
3. Jalankan tunnel: `cloudflared tunnel --url http://localhost:8000`.
4. Buka URL HTTPS tunnel di Chrome Android, login sebagai klien, lalu tekan **Aktifkan** pada banner notifikasi.
5. Setujui izin notifikasi. Aplikasi akan mendaftarkan service worker dan mengirim notifikasi uji coba.

Membuat VAPID baru (hanya sekali; mengganti key membuat langganan lama tidak valid):

```powershell
$env:OPENSSL_CONF="C:\php-8.6.0\extras\ssl\openssl.cnf"
php artisan webpush:vapid
```

Pengingat otomatis dijalankan oleh scheduler:

```powershell
php artisan schedule:work
```

Di Uppcoder, scheduler berjalan lewat `php artisan schedule:work` yang dikelola platform. Di alwaysdata, jalankan `php artisan schedule:run` dari cron setiap menit. Perintah manual:

```powershell
php artisan ingataja:send-reminders
php artisan ingataja:send-reminders --hours=48
php artisan ingataja:send-routine-reminders
```

Pengingat tugas hanya dikirim kepada klien yang belum menandai tugas selesai. Pengingat jadwal harian dikirim 10 menit sebelum kegiatan. Pengiriman yang sama tidak diulang pada hari yang sama berkat tabel `reminder_deliveries`.

Panduan lengkap: [docs/pwa-notifikasi.md](docs/pwa-notifikasi.md).

## Jadwal harian dari Word

File sumber disimpan di `storage/app/imports/jadwal-kegiatan-sehari.docx`. Import dilakukan sekali:

```powershell
php artisan ingataja:import-daily-routine
```

Setelah import, admin dapat mengubah jadwal melalui menu **Jadwal Harian**. Detail ada di [docs/jadwal-harian.md](docs/jadwal-harian.md).

## Pengujian dan build

```powershell
php artisan test
npm.cmd run build
vendor\bin\pint
```

## Struktur penting

```text
app/Http/Controllers/Admin       CRUD admin
app/Http/Controllers/Student     halaman klien
app/Services/DocxRoutineImporter.php
app/Console/Commands/SendReminders.php
app/Console/Commands/SendRoutineReminders.php
app/Console/Commands/ImportDailyRoutine.php
app/Console/Commands/CreateAdmin.php
database/seeders/DemoSeeder.php
app/Notifications               notifikasi database + Web Push
resources/views/admin            tampilan admin
resources/views/student          tampilan klien
resources/views/legal/privacy    kebijakan privasi
resources/js/pwa.js              pendaftaran service worker dan push
storage/app/imports             sumber file Word jadwal harian
public/sw.js                     service worker
public/manifest.webmanifest      manifest PWA
public/icons                     ikon PWA
```

## Dokumentasi

- [ERD](docs/erd.md)
- [Use case](docs/use-case.md)
- [Jadwal harian](docs/jadwal-harian.md)
- [Panduan PWA dan notifikasi](docs/pwa-notifikasi.md)
- [Panduan antarmuka](docs/ui-guide.md)
- [Deploy Uppcoder](docs/deployment-uppcoder.md)
- [Deploy alwaysdata (alternatif)](docs/deployment-alwaysdata.md)

## Keamanan

- Jangan commit `.env`, VAPID private key, atau database produksi.
- Password disimpan dengan hash Laravel.
- Login dibatasi rate limit dan akun nonaktif tidak dapat masuk.
- Klien hanya dapat mengubah penyelesaian tugas milik kelasnya sendiri.
- `DatabaseSeeder` demo ditolak di production; gunakan `ingataja:create-admin` dan `DemoSeeder`.
- Reset password admin menghasilkan password acak, bukan password default.
- Halaman login hanya menampilkan akun demo; kredensial admin tidak ditampilkan.
- Data Annisa dan data demo berada di kelas berbeda agar tidak saling terlihat.
- Setelah masa tugas, matikan akun demo dengan `SHOW_DEMO_ACCOUNT=false`.
