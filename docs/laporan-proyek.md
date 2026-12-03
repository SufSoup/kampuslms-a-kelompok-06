# Laporan Proyek Akhir — KampusLMS

**Mata kuliah:** SI2514024 — Pemrograman Web
**Kelompok:** 06, Kelas A
**Anggota:** Muhammad Ikhsyan, Muhammad Farraz Kanz, Muhammad Syahid Ridho, Muhammad Yusuf Pratama
**Baseline dokumentasi:** commit `1ca0086` (`origin/dev`), 3 Desember 2026

> Laporan ini merangkum implementasi dan bukti yang tersedia di repository. Hasil pengujian lokal, catatan pengujian produksi anggota, konfigurasi CI, dan status operasional Railway dibedakan. Status GitHub Actions terbaru, worker Railway, persistensi volume, dan pengujian perangkat seluler belum diverifikasi ulang saat laporan ini disusun.

## 1. Pendahuluan

Aktivitas pembelajaran memerlukan satu tempat untuk mengelola mata kuliah, materi, tugas, pengumpulan, dan penilaian. KampusLMS dikembangkan sebagai aplikasi web untuk mempertemukan tiga peran utama—admin, dosen, dan mahasiswa—dalam alur tersebut.

Tujuan proyek adalah menghasilkan sistem yang dapat digunakan untuk mengelola aktivitas belajar, membatasi data sesuai peran dan kepemilikan, serta menyediakan antarmuka web dan REST API. Ruang lingkup mencakup alur akademik tersebut, notifikasi, penyimpanan file privat, dashboard, dan Fitur 17 berupa kurasi sumber belajar beserta penanda baca per mahasiswa.

## 2. Analisis Kebutuhan

### Aktor dan kebutuhan fungsional

| Aktor | Kebutuhan utama |
|---|---|
| Admin | Mengelola pengguna dan mata kuliah, menetapkan dosen, mendaftarkan mahasiswa, serta memantau statistik. |
| Dosen | Mengelola materi dan tugas untuk mata kuliah yang diampu, memantau pengumpulan, memberi nilai, dan mengkurasi sumber belajar. |
| Mahasiswa | Melihat mata kuliah yang diikuti, materi dan tugas yang tersedia, mengumpulkan berkas, melihat nilai, serta menandai sumber belajar yang telah dibaca. |
| API client | Melakukan autentikasi token dan menggunakan endpoint mata kuliah, materi, sumber belajar, tugas, submission, nilai, dan notifikasi dengan pembatasan akses yang sama. |

### Kebutuhan nonfungsional

- **Otorisasi:** setiap aksi pada objek diperiksa di server; menyembunyikan tombol di Blade bukan pengganti otorisasi.
- **Privasi:** submission disimpan pada disk privat dan hanya dapat diunduh melalui route yang mengotorisasi pengguna.
- **Kinerja:** daftar besar dipaginasi, relasi yang dibutuhkan dimuat secara eksplisit, dan statistik dashboard yang aman di-cache.
- **Keandalan:** notifikasi asinkron memakai database queue; kegagalan atau worker yang tidak aktif harus dipantau sebagai risiko operasional.
- **Konsistensi:** zona waktu aplikasi dikonfigurasi melalui `APP_TIMEZONE`, dengan default `Asia/Jakarta`.

## 3. Perancangan

### Model data

Diagram berikut meringkas relasi utama berdasarkan migrasi database. Tabel pendukung Laravel seperti `jobs`, `failed_jobs`, `notifications`, dan `personal_access_tokens` tidak seluruhnya ditampilkan.

```mermaid
erDiagram
    USERS ||--o{ COURSES : mengampu
    USERS ||--o{ MATERIALS : mengunggah
    COURSES ||--o{ MATERIALS : memiliki
    COURSES ||--o{ ASSIGNMENTS : memiliki
    USERS ||--o{ ASSIGNMENTS : membuat
    ASSIGNMENTS ||--o{ SUBMISSIONS : menerima
    USERS ||--o{ SUBMISSIONS : mengumpulkan
    SUBMISSIONS ||--o| GRADES : memperoleh
    USERS ||--o{ GRADES : memberi
    COURSES ||--o{ COURSE_USER : enrollment
    USERS ||--o{ COURSE_USER : terdaftar
    COURSES ||--o{ LEARNING_RESOURCES : memiliki
    USERS ||--o{ LEARNING_RESOURCES : mengkurasi
    LEARNING_RESOURCES ||--o{ LEARNING_RESOURCE_READS : dibaca
    USERS ||--o{ LEARNING_RESOURCE_READS : menandai
```

`course_user` memiliki unique composite pada pasangan mata kuliah dan mahasiswa. `submissions` membatasi satu submission per pasangan tugas dan mahasiswa. `grades.submission_id` unik sehingga satu submission memiliki paling banyak satu nilai. Penghapusan relasi menggunakan kombinasi cascade dan restrict sesuai tanggung jawab data; berkas privat dibersihkan melalui lifecycle model sebelum penghapusan berantai.

### Struktur route dan API

- Route web publik mencakup beranda, login, reset password, dan health check `/up`.
- Route admin berada pada `/admin/*`; route dosen pada `/dosen/*`; route mahasiswa pada `/mahasiswa/*`.
- API JSON menggunakan prefix `/api/v1`; endpoint login mengeluarkan token Sanctum dan endpoint terautentikasi mengharuskan Bearer token.
- Endpoint dan kontrak request/response dirinci di [docs/api.md](./api.md).

## 4. Implementasi dan Keputusan Arsitektur

1. **Laravel MVC dan Blade.** Antarmuka web dirender di server menggunakan Blade; aset CSS dibangun dengan Vite. Pilihan ini menjaga alur formulir, autentikasi session, dan halaman per peran tetap sederhana untuk cakupan proyek.
2. **Pemeriksaan otorisasi di backend.** Middleware role membatasi kelompok route, sedangkan Gate/Policy memeriksa kepemilikan objek. API menggunakan token Sanctum dan Resource agar field yang dikirim dapat dikendalikan.
3. **File submission privat.** File disimpan di `storage/app/private`, tidak disajikan sebagai file publik. Route download memeriksa otorisasi sebelum mengirim file. Event `deleting` model membersihkan file; penghapusan record anak melalui Eloquent diperlukan sebelum cascade database agar event tersebut dijalankan.
4. **Database queue.** Notifikasi diproses oleh worker terpisah agar request utama tidak perlu menjalankan pekerjaan asinkron. Dampaknya, worker harus selalu aktif dan kegagalan perlu dipantau.
5. **Dashboard caching.** Statistik agregat memakai cache TTL 10 menit dengan invalidasi saat model relevan berubah. Nilai individual, feedback, dan status submission real-time tidak dimasukkan ke cache.
6. **Pagination dan query loading.** Koleksi dibatasi dengan pagination; relasi yang digunakan dimuat secara eksplisit untuk menghindari pemuatan seluruh data atau lazy-loading yang tidak terkontrol.
7. **Database per lingkungan.** Test suite memakai SQLite in-memory agar terisolasi, sedangkan konfigurasi CI dan produksi menggunakan MySQL 8.

## 5. Pengujian

### Hasil lokal

Pada 3 Desember 2026, `php artisan test` dijalankan dari `lms/` setelah sinkronisasi ke baseline `1ca0086`:

| Hasil | Nilai |
|---|---:|
| Test berhasil | 223 |
| Assertions | 932 |
| Test gagal | 0 |
| Durasi | 137,42 detik |

Run memakai SQLite in-memory. Workspace saat itu juga berisi `lms/tests/Feature/ManualPerformanceBenchmarkTest.php` yang belum dilacak Git, dan test tersebut ikut dijalankan. Karena itu angka di atas adalah hasil lokal pada worktree tersebut, bukan hasil test atas commit bersih atau hasil CI.

Test suite mencakup unit dan feature test untuk API, autentikasi, authorization/IDOR, enrollment, materi, assignment, upload submission, grading, queue dan notifikasi, dashboard/cache, error pages, serta lifecycle file. Contoh bukti regresi tercatat di [docs/debugging.md](./debugging.md).

### CI dan batas verifikasi

Workflow [`.github/workflows/ci.yml`](../.github/workflows/ci.yml) menyiapkan PHP 8.4, Node.js 20, dan MySQL 8.0; membangun aset, menjalankan migrasi, lalu menjalankan `php artisan test`. Workflow tersedia, tetapi status run GitHub Actions terbaru tidak diperiksa saat laporan ini dibuat. Perintah build aset dan Pint juga tidak dijalankan ulang pada sesi dokumentasi ini.

## 6. Keamanan

| Risiko | Pertahanan yang diterapkan | Bukti/catatan |
|---|---|---|
| Akses objek lintas dosen atau mahasiswa (IDOR) | Pemeriksaan Policy/Gate dan query berdasarkan relasi pengguna; endpoint API mengembalikan penolakan yang sesuai. | Matriks skenario dan nama test ada di [docs/keamanan.md](./keamanan.md). |
| Pengguna non-admin mengakses administrasi | Middleware `role:admin` melindungi route admin. | Dicakup oleh `SecurityMatrixCoverageTest` dan `CourseEnrollmentTest`. |
| Perubahan role melalui mass assignment | Field role tidak dapat diubah lewat payload update pengguna. | Dicakup oleh test mass-assignment pada matriks keamanan. |
| Pengunduhan file submission tanpa izin | File disimpan pada disk privat dan download melalui route yang menjalankan otorisasi. | Catatan pengujian lokal dan produksi tersedia di [docs/deployment.md](./deployment.md). |
| Kebocoran kredensial atau detail exception | Secret disimpan di environment; `APP_DEBUG` produksi harus `false`; halaman error kustom tidak menampilkan stack trace. | Dokumen deployment mencatat pemeriksaan `.env` menghasilkan 404; status runtime perlu diverifikasi kembali oleh pengelola. |
| Kebocoran penanda baca sumber belajar | Status baca terikat pada pengguna yang terautentikasi, bukan `user_id` dari request. | Test anti-IDOR web dan API tercantum di [docs/keamanan.md](./keamanan.md). |

Hasil test lokal dan catatan pemeriksaan produksi memiliki cakupan berbeda; test lokal tidak membuktikan bahwa setiap endpoint telah diuji langsung pada Railway.

## 7. Deployment

Aplikasi dikemas dengan Docker multi-stage: Node.js 20 membangun aset Vite, lalu PHP 8.4 dengan Apache menjalankan Laravel. Railway menyediakan domain HTTPS dan MySQL; container menjalankan migrasi serta cache warm-up saat startup. Seeding tidak dijalankan otomatis.

Dokumen [docs/deployment.md](./deployment.md) mencatat pemeriksaan produksi yang sudah dilaporkan, termasuk HTTPS, akses `/.env`, API, authorization, dan file submission. Beberapa hal masih memerlukan konfirmasi pengelola, khususnya worker Railway, persistensi volume untuk file, dan environment variables aktual. Hasil integrasi yang dicatat anggota ada di [docs/integrasi.md](./integrasi.md).

### Catatan operasional penting

- Docker menjalankan `composer install --no-dev`. Saat baseline laporan ini, `fakerphp/faker` tercatat di `require-dev`, sedangkan `DatabaseSeeder` menggunakan `fake()` melalui model factory. Seeding penuh di image produksi berisiko gagal tanpa Faker; hindari `migrate:fresh --seed` di produksi.
- `DemoAccountSeeder` tidak memakai Faker, tetapi password demo produksi wajib diberikan melalui environment variable `DEMO_*_PASSWORD`.
- Database queue memerlukan worker terpisah. Dokumentasi deployment menyatakan keberadaan dan status worker Railway belum dikonfirmasi.
- Jalankan pengujian yang mengubah data hanya pada lingkungan lokal atau staging yang aman.

## 8. Refleksi

### Yang berjalan baik

- Pemisahan otorisasi per role dan per objek didukung oleh test jalur sukses maupun penolakan.
- Perubahan performa menggunakan pagination, eager loading, indeks, dan cache agregat dengan invalidasi yang ditest.
- Test regresi berhasil mengungkap ketergantungan cleanup file pada event Eloquent: penghapusan cascade langsung di database tidak menjalankan event model anak.
- Perbedaan aturan deadline Web/API telah dicatat dan sekarang memiliki test pada kedua jalur, termasuk batas tepat waktu dan `allow_late`.

### Kendala dan pelajaran

1. **Reverse proxy Railway.** Riwayat mencatat perbaikan trust proxy (`a8345a6`); bootstrap saat ini mempercayai forwarded headers dari semua proxy. Ini menyelesaikan kebutuhan URL di balik proxy pada deployment tersebut, tetapi perubahan proxy/header tetap perlu diuji di staging dan ditinjau ulang bila topologi berubah.
2. **Faker dan build `--no-dev`.** Riwayat memiliki commit yang memindahkan Faker ke dependency produksi, tetapi manifest saat ini menempatkannya kembali di `require-dev`. Karena `DatabaseSeeder` memakai factory Faker sementara Docker mengecualikan dependency development, seeding penuh di produksi belum aman untuk dianggap berhasil. Jika proyek diulang, validasi image produksi bersih dengan `--no-dev` dan pisahkan seeder akun demo dari seeder fixture yang membutuhkan Faker.
3. **Rollback indeks foreign key.** Migrasi indeks performa perlu mempertahankan indeks pendukung `courses.lecturer_id` ketika rollback composite index. Perbaikan dan test reversibilitas tersedia; setiap migrasi tetap harus diuji pada `up`, `down`, dan migrasi ulang.
4. **Paritas deadline.** Jalur Web dan API sempat memiliki perilaku terlambat yang berbeda. Pelajarannya adalah aturan domain perlu diuji pada setiap entry point, bukan hanya form web.
5. **Queue worker.** Database queue dapat menerima pekerjaan saat worker mati, tetapi notifikasi tertunda. Pengujian lokal menunjukkan pemrosesan setelah worker dijalankan kembali; worker produksi Railway masih belum dikonfirmasi dalam dokumentasi operasional.
6. **Bukti akhir perlu dipisahkan.** Hasil lokal, test CI, dan pemeriksaan live tidak saling menggantikan. Langkah berikutnya adalah menyimpan bukti run CI terbaru, memverifikasi worker dan volume di Railway, lalu menyelesaikan pengujian mobile dengan screenshot aktual.

## 9. Pembagian Kerja

Berikut ringkasan berdasarkan fokus kontribusi dan riwayat commit. Angka commit menggunakan `git shortlog -sne HEAD` pada baseline `1ca0086`, dikelompokkan berdasarkan email author ke anggota dan mencakup merge commit.

| Anggota | Fokus kontribusi | Commit author |
|---|---|---:|
| Muhammad Ikhsyan | Fitur 17, autentikasi/route role, rekap nilai, Docker/deployment | 69 |
| Muhammad Farraz Kanz | Validasi, file privat/anti-IDOR, indeks performa, security/UI | 56 |
| Muhammad Syahid Ridho | Model/migrasi, otorisasi, grading web, dashboard caching | 52 |
| Muhammad Yusuf Pratama | Enrollment, demo accounts, queue, pagination/benchmark | 33 |

Nama author Git tidak sepenuhnya seragam. Pengelompokan di atas mempertahankan total per email yang teridentifikasi pada `git shortlog -sne`; kontribusi fungsi tidak hanya ditentukan oleh jumlah commit. README memuat tabel dan catatan pengelompokan yang sama.

## 10. Lampiran

### Ringkasan test lokal

```text
Command: cd lms; php artisan test
Date: 2026-12-03
Result: 223 passed, 932 assertions, 0 failed
Duration: 137.42s
Scope note: includes untracked ManualPerformanceBenchmarkTest.php
```

### Screenshot yang tersedia di repository

- [Dashboard admin](./dokumentasi/dashboard%20admin.png)
- [Membuat mata kuliah](./dokumentasi/buat%20matkul.png)
- [Mendaftarkan mahasiswa ke mata kuliah](./dokumentasi/nambahin%20mahasiswa%20ke%20matkul.png)
- [Menambah materi](./dokumentasi/tambah%20materi.png)
- [Daftar tugas mahasiswa](./dokumentasi/daftar%20tugas%20mahasiswa.png)
- [Mahasiswa mengumpulkan tugas](./dokumentasi/mahasiswa%20kumpul%20tugas.png)
- [Dosen memberi nilai](./dokumentasi/dosen%20beri%20nilai.png)

Screenshot di atas sudah tersedia, tetapi bukti tampilan pada viewport HP belum tercatat. Rujukan tambahan: [README](../README.md), [spesifikasi proyek](../Materi/01-spesifikasi-proyek-kampuslms.md), [modul Minggu 13–16](../Materi/06-modul-minggu-13-16.md), dan enam dokumen teknis yang ditautkan pada README.
