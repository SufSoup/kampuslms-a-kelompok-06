# KampusLMS — Kelompok 06 (Kelas A)

KampusLMS adalah aplikasi Learning Management System untuk mendukung pengelolaan mata kuliah dan aktivitas belajar admin, dosen, dan mahasiswa.

- **Aplikasi produksi:** [KampusLMS di Railway](https://kampuslms-a-kelompok-06-production.up.railway.app)
- **Status dan panduan operasional:** [Dokumentasi deployment](docs/deployment.md)

## Fitur

- Pengelolaan pengguna, mata kuliah, dan pendaftaran mahasiswa.
- Pengelolaan materi pembelajaran, termasuk penyimpanan file privat.
- Pembuatan tugas, pengumpulan berkas, pemantauan, penilaian, dan rekap nilai.
- Dashboard per peran dan notifikasi berbasis database queue.
- REST API terautentikasi di `/api/v1`.
- **Fitur diferensiasi 17:** kurasi sumber belajar dan penanda baca per mahasiswa dengan pembatasan akses.

## Anggota dan kontribusi

| Nama | NIM | Fokus kontribusi | Commit author |
|---|---:|---|---:|
| Muhammad Ikhsyan | 10241049 | Fitur 17, autentikasi dan route peran, optimasi rekap nilai, Docker dan deployment | 69 |
| Muhammad Farraz Kanz | 10241047 | Validasi, file privat dan anti-IDOR, indeks performa, audit keamanan dan UI | 56 |
| Muhammad Syahid Ridho | 10241051 | Model dan migrasi inti, otorisasi assignment/submission, grading web, dashboard caching | 52 |
| Muhammad Yusuf Pratama | 10241053 | Course enrollment, akun demo, queue notifikasi, pagination dan benchmark | 33 |

Angka commit dihitung dari `git shortlog -sne HEAD` pada baseline `1ca0086`, dikelompokkan berdasarkan email author ke anggota yang bersangkutan (termasuk alias author dan merge commit). Riwayat yang lebih baru dapat mengubah angka tersebut.

## Teknologi

- Laravel 12 dan PHP 8.4.1 atau lebih baru dalam seri 8.4.
- Blade, CSS, Vite, dan Tailwind CSS 4.
- MySQL 8 untuk CI/produksi; konfigurasi lokal bawaan menggunakan SQLite.
- Laravel Sanctum untuk autentikasi API.
- Database queue untuk pekerjaan asinkron seperti notifikasi.
- Docker, Apache, dan Railway untuk deployment.

## Instalasi lokal (PowerShell)

Persyaratan: PHP 8.4.1+, Composer 2, dan Node.js 20.

Dari root repository:

```powershell
Set-Location lms
composer install
npm ci
npm run build
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
}
if (-not (Test-Path database\database.sqlite)) {
    New-Item -ItemType File -Path database\database.sqlite | Out-Null
}
php artisan key:generate
php artisan migrate:fresh --seed
```

`.env.example` menggunakan SQLite dan menyediakan kata sandi demo lokal bawaan. Ubah nilai `DEMO_*_PASSWORD` di `.env` bila perlu; jangan gunakan nilai lokal tersebut sebagai kredensial produksi.

Akun lokal utama setelah seeding:

| Peran | Email | Kata sandi bawaan lokal |
|---|---|---|
| Admin | `admin@kampuslms.test` | `password` |
| Dosen | `dosen@kampuslms.test` | `password` |
| Mahasiswa | `mahasiswa@kampuslms.test` | `password` |

Jalankan server dan worker pada terminal terpisah, keduanya dari direktori `lms/`:

```powershell
php artisan serve
```

```powershell
php artisan queue:work
```

Worker diperlukan untuk memproses pekerjaan notifikasi yang menggunakan database queue. Untuk menghentikannya, tekan `Ctrl+C`.

## Pengujian

Dari direktori `lms/`:

```powershell
php artisan test
```

Workflow GitHub Actions juga menjalankan build aset, migrasi MySQL, dan test suite. Status workflow terbaru perlu diperiksa di GitHub; keberadaan workflow saja tidak membuktikan run terakhir berhasil.

## Deployment

Aplikasi dibangun dengan Docker multi-stage dan dijalankan di Railway. Konfigurasi produksi, environment variables, penyimpanan file, queue worker, serta hasil verifikasi tersedia di [docs/deployment.md](docs/deployment.md). Jangan menaruh `APP_KEY`, password, token, atau kredensial produksi dalam repository.

## Dokumentasi

| Dokumen | Isi |
|---|---|
| [docs/api.md](docs/api.md) | Kontrak REST API |
| [docs/keamanan.md](docs/keamanan.md) | Pertahanan akses dan matriks IDOR |
| [docs/performa.md](docs/performa.md) | Pengukuran dan keputusan optimasi |
| [docs/deployment.md](docs/deployment.md) | Deployment dan operasional |
| [docs/debugging.md](docs/debugging.md) | Temuan bug dan pengujian regresi |
| [docs/integrasi.md](docs/integrasi.md) | Pemeriksaan integrasi dan hasil test |
| [docs/laporan-proyek.md](docs/laporan-proyek.md) | Laporan proyek akhir |
