# Panduan Antarmuka

## Prinsip desain

1. **Jelas untuk klien 7-18 tahun**: teks singkat, hierarki kuat, dan aksi utama terlihat tanpa banyak klik.
2. **Mobile first**: navigasi bawah untuk klien, tabel admin berubah menjadi kartu pada layar kecil.
3. **Konsisten**: komponen Blade yang sama dipakai ulang untuk input, badge, header, dan empty state.
4. **Tenang dan ramah**: palet sky/emerald, sudut membulat, bayangan halus, tanpa animasi berlebihan.
5. **Aksesibel**: kontras teks memadai, label form eksplisit, fokus terlihat, tombol memiliki teks atau `aria-label`.

## Token visual

| Token | Nilai | Pemakaian |
| --- | --- | --- |
| Warna utama | Sky 500 `#0ea5e9` | tombol utama, tautan aktif, aksen, theme-color PWA |
| Warna sukses | Emerald 500 `#10b981` | tugas selesai, status aktif |
| Warna peringatan | Amber 500 `#f59e0b` | pengumuman, tenggat dekat |
| Warna bahaya | Rose 500 `#f43f5e` | hapus, terlambat |
| Latar halaman | Slate 50 `#f8fafc` | latar utama |
| Permukaan | Putih | kartu, panel, form |
| Teks utama | Slate 900 `#0f172a` | judul dan isi |
| Teks sekunder | Slate 500 `#64748b` | metadata, bantuan |
| Radius | 12-24 px | kartu dan tombol |
| Font | Nunito Variable | teks antarmuka |

Warna mata pelajaran disimpan pada kolom `subjects.color` dan ditampilkan melalui komponen `x-subject-dot`.

## Breakpoint

| Layar | Perilaku |
| --- | --- |
| < 640 px | satu kolom, navigasi bawah klien, tombol aksi penuh |
| 640-1024 px | dua kolom untuk statistik/kartu, tabel mulai terlihat |
| > 1024 px | sidebar admin, grid tiga kolom, tabel penuh |

## Komponen bersama

- `x-page-header`: judul, deskripsi, dan slot aksi halaman.
- `x-stat-card`: angka ringkas dengan ikon dan warna.
- `x-badge`: status (aktif, nonaktif, selesai, terlambat).
- `x-subject-dot`: penanda warna mata pelajaran.
- `x-empty-state`: pesan saat data kosong dengan aksi opsional.
- `x-lifestyle-chart`: grafik garis tren persentase checklist gaya hidup per hari (SVG server-side) dengan tabel rincian di dalam `<details>`.
- `x-form.input`, `x-form.select`, `x-form.textarea`, `x-form.checkbox`: kontrol form dengan label dan pesan error.
- Heroicons: seluruh ikon memakai SVG Heroicons, bukan emoji.

## Peta layar

### Admin

- Dasbor: statistik klien/kelas/tugas/kegiatan, tugas mendatang, pengumuman terbaru.
- Data klien: daftar, tambah, edit, aktif/nonaktif, reset password, hapus.
- Kelas, mata pelajaran, jadwal, kegiatan, tugas, pengumuman: CRUD dengan tabel responsif.
- Jadwal harian: daftar rutinitas per klien, tambah/edit, aktif/nonaktif, dan pengaturan pengingat.
- Jadwal pelajaran: jadwal kelas dan jadwal pribadi klien (badge Pribadi beserta nama pemilik).
- Checklist gaya hidup: input entri (klien, tanggal, target harian, kegiatan, sudah dilakukan ya/tidak, catatan), ringkasan statistik, grafik garis tren perkembangan per klien, dan riwayat checklist.
- Progres tugas: ringkasan klien yang sudah/belum selesai; tugas pribadi menampilkan pemiliknya.

### Klien

- Beranda: sapaan, progres tugas, grafik perkembangan gaya hidup 7 hari terakhir, jadwal hari ini, kegiatan terdekat, pengumuman, banner push.
- Gaya Hidup: grafik garis tren perkembangan checklist (read-only) dengan pilihan periode 7/14/30 hari serta riwayat checklist per tanggal.
- Jadwal: jadwal kelas dan jadwal pribadi per hari dengan warna mapel; tombol tambah/edit/hapus untuk jadwal pribadi.
- Jadwal harian: timeline rutinitas, penanda kegiatan sekarang/berikutnya, info pengingat, serta tombol tambah/edit/nonaktifkan/hapus.
- Tugas: daftar tugas kelas dan pribadi, filter status, tombol selesai/batal, serta tambah/edit/hapus tugas pribadi.
- Kegiatan: kartu kegiatan sekolah dan pribadi mendatang/lewat, dengan tambah/edit/hapus untuk kegiatan pribadi.
- Kalender: grid bulanan, agenda tanggal terpilih.
- Notifikasi: daftar notifikasi, tautan aksi, tandai semua dibaca.

## Pola interaksi

- Aksi destruktif memakai konfirmasi dan warna rose.
- Form menampilkan error di bawah field terkait dan mempertahankan input lama.
- Tombol simpan menunjukkan state loading saat Alpine memproses.
- Empty state selalu menjelaskan langkah berikutnya, bukan hanya “tidak ada data”.
- Notifikasi yang belum dibaca diberi latar dan titik penanda; setelah dibuka, status berubah menjadi dibaca.

## Aksesibilitas

- Setiap input memiliki `<label>` yang terhubung.
- Tombol ikon memiliki `aria-label`.
- Fokus keyboard memakai ring sky.
- Status tidak hanya dibedakan lewat warna; teks status selalu disertakan.
- Target sentuh minimal 44 x 44 px pada navigasi dan tombol aksi.
- Teks utama minimal 14 px; judul halaman 24-32 px.
