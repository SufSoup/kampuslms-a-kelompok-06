# Catatan Minggu 15 — Muhammad Yusuf Pratama

- **NIM:** 10241053
- **Kelompok:** 06, Kelas A
- **Branch lokal saat pengerjaan:** `yusuf-temporary`
- **Baseline:** `1ca0086` (sama dengan `origin/dev`)
- **Cakupan:** finalisasi README, audit dokumentasi, laporan akhir, dan catatan checkpoint lokal

## BUILD — Finalisasi dokumentasi

### README

`README.md` kini menjelaskan fitur wajib dan Fitur 17, teknologi, instalasi lokal PowerShell, akun demo lokal, cara menjalankan server/queue/test, deployment, enam dokumentasi teknis, dan laporan akhir. Tabel anggota mencantumkan jumlah commit berdasarkan `git shortlog -sne HEAD` yang dikelompokkan menurut identitas author; alias nama author dijelaskan agar angka tidak tampak sebagai hitungan tanpa dasar.

Password yang ditampilkan hanya default akun lokal dari `.env.example`. Kredensial produksi tidak dicantumkan.

### Audit silang enam dokumen

| Dokumen | Hasil audit |
|---|---|
| [API](../api.md) | Kontrak API mencakup prefix `/api/v1`, Sanctum, endpoint peran, dan contoh akun lokal. |
| [Keamanan](../keamanan.md) | Matriks IDOR menyebut pertahanan server-side dan test terkait; tidak menyamakan hasil lokal dengan bukti seluruh endpoint produksi. |
| [Performa](../performa.md) | Angka query dipertahankan sebagai pengukuran historis Minggu 11, bukan diklaim sebagai benchmark terbaru. |
| [Deployment](../deployment.md) | Hasil test lokal diperbarui; ditambahkan catatan bahwa Faker berada di `require-dev` sementara `DatabaseSeeder` memakai factory Faker dan Docker memakai `--no-dev`. Worker dan volume Railway tetap perlu dikonfirmasi. |
| [Debugging](../debugging.md) | Temuan dan test regresi saling tertaut; tidak ada klaim bahwa temuan historis masih aktif. |
| [Integrasi](../integrasi.md) | Hasil lokal terbaru diperbarui dan dibedakan dari CI/produksi; cakupan test benchmark lokal yang belum dilacak dijelaskan. |

Tautan lokal pada README dan laporan diperiksa terhadap berkas repository. Screenshot integrasi yang sudah tersedia ditautkan pada laporan; bukti tampilan HP belum tersedia.

### Laporan proyek akhir

Laporan sepuluh bab dibuat di [docs/laporan-proyek.md](../laporan-proyek.md): pendahuluan, kebutuhan, desain/ERD, implementasi, pengujian, keamanan, deployment, refleksi, pembagian kerja, dan lampiran. Bagian refleksi menandai keterbatasan yang belum diverifikasi, termasuk Faker pada image `--no-dev`, status worker produksi, run CI terbaru, dan bukti mobile.

## READ — Studi kode Syahid

Review kode lokal mencakup alur grading web dan dashboard caching:

- `SubmissionController::courseGrades` mengotorisasi akses course, memuat dosen, memfilter submission melalui assignment pada course itu, melakukan eager loading student/assignment/grade grader, lalu memaginasi 25 item.
- Dashboard memilih data menurut role. Statistik admin serta course dosen di-cache selama 10 menit; key cache dosen dipisahkan per user. Data mahasiswa tidak memakai cache dashboard yang sama.
- [DashboardCachingTest](../../lms/tests/Feature/DashboardCachingTest.php) memeriksa isolasi cache per dosen dan invalidasi saat data course, materi, tugas, submission, nilai, atau enrollment berubah.
- `GradingWebTest::test_course_grade_report_shows_empty_state_when_course_has_no_submissions` menguji empty state rekap dosen untuk mata kuliah tanpa submission.

Ini adalah catatan hasil pemeriksaan kode di workspace, bukan klaim bahwa sesi penjelasan berpasangan atau latihan interview dengan Syahid sudah dilakukan.

## BREAK — Pemeriksaan lokal dan batasannya

| Pemeriksaan | Hasil |
|---|---|
| Kode empty state `admin.users.index` | View menampilkan pesan “Tidak ada pengguna yang ditemukan.” dan menyediakan aksi tambah pengguna. |
| Kode empty state `mahasiswa.grades.index` | View menampilkan pesan “Anda belum mengumpulkan tugas apa pun.” |
| Test empty state | Test rekap dosen tanpa submission ditemukan; tidak ditemukan test khusus untuk empty state daftar pengguna atau rekap nilai mahasiswa. |
| `migrate:fresh` tanpa seeder | Tidak dijalankan agar database lokal yang mungkin berisi data tidak terhapus. Test suite memakai database SQLite in-memory. |
| Tampilan viewport HP 360–390 px | Belum diuji secara visual pada browser/perangkat; tidak ada screenshot mobile yang diklaim. |

## Verifikasi yang dijalankan

Dari direktori `lms/`, `php artisan test` lulus pada 3 Desember 2026:

```text
223 passed
932 assertions
0 failed
Duration: 137.42s
```

Run memakai SQLite in-memory dan mencakup `tests/Feature/ManualPerformanceBenchmarkTest.php` yang belum dilacak Git di workspace saat itu. Karena itu hasil di atas tidak diklaim sebagai run atas commit bersih atau hasil GitHub Actions. Workflow CI tersedia, tetapi status run terbaru tidak diperiksa.

## Tindak lanjut di luar pengerjaan lokal ini

- Periksa status CI GitHub dan jalankan ulang pemeriksaan pada branch/commit bersih.
- Verifikasi worker queue, persistensi volume, dan environment variables di Railway oleh pengelola deployment.
- Selesaikan uji empty state tanpa seeder dan uji tampilan mobile dengan bukti aktual pada lingkungan terisolasi.
- Pastikan strategi dependency Faker dan seeding produksi diputuskan sebelum menjalankan seeder penuh.
- Sinkronisasi `dev` ke `main` dilakukan setelah review/CI dan persetujuan tim; tidak dilakukan pada tugas lokal ini.
