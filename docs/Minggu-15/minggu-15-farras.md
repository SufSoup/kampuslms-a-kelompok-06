# Catatan Minggu 15 — Integrasi Proyek & Perapian Akhir

- **Nama:** Muhammad Farras Kanz
- **NIM:** 10241047
- **Kelompok:** Kelompok 06 (Kelas A)
- **Branch kerja:** `parass`
- **Fokus:** Konfirmasi penghapusan enrollment, konsistensi label, empty state, teks panjang, dan responsivitas mobile.

## BREAK — Uji Ketahanan (40 Menit)

| # | Yang dicoba | Status | Hasil / observasi |
|---|---|---|---|
| 1 | `migrate:fresh` tanpa seeder, buka seluruh halaman | **Tidak dijalankan** | `.env` memakai SQLite dan file database lokal sudah ada; tidak dapat dipastikan sebagai database disposable. Perintah destruktif tidak dijalankan agar data lokal tidak terhapus. Empty state diperiksa melalui kode; test monitoring menguji course tanpa mahasiswa. |
| 2 | Buat course tanpa mahasiswa, buka rekap nilai | **Sebagian diuji** | `LecturerSubmissionMonitoringTest::test_empty_course_roster_has_an_explanatory_message` lulus untuk halaman monitoring dengan 0 mahasiswa. Rekap nilai tidak diuji langsung pada database kosong. |
| 3 | Tugas dengan deadline kemarin, coba kumpulkan | **Diuji otomatis** | `StudentSubmissionUploadTest` menguji `due_at = now()->subDay()`: pengumpulan ditolak saat `allow_late=false`, dan diterima serta ditandai terlambat saat `allow_late=true`. Kedua test lulus dalam suite. |
| 4 | Nama mata kuliah 200 karakter dan nama berkas sangat panjang | **Audit CSS; belum diuji visual** | Tidak ada pembatasan input yang ditambahkan. Judul, deskripsi, metadata berkas, dan link memiliki aturan pemenggalan. Nama 200 karakter belum dimasukkan melalui UI dan hasil render browser belum diverifikasi. |
| 5 | Buka aplikasi di layar HP | **Audit kode; belum diuji visual** | CSS breakpoint `max-width: 640px` mencakup viewport 360px, 375px, dan 390px. Navbar dipadatkan, container responsif, dan tabel memakai scroll horizontal. Browser/alat uji visual tidak tersedia, sehingga tidak mengklaim hasil pemeriksaan visual. |
| 6 | Akses `/dashboard` tanpa login | **Audit route** | `php artisan route:list --path=dashboard -v` menunjukkan middleware `Authenticate`. Request HTTP tanpa login belum dijalankan pada sesi ini. |
| 7 | Ubah `APP_TIMEZONE`, periksa tanggal | **Diuji otomatis** | `ErrorPageTest::test_notifications_and_dashboard_format_dates_in_jakarta_timezone` lulus dalam suite; memverifikasi konversi waktu notifikasi ke `Asia/Jakarta` dan format tanggal dashboard. Variabel environment tidak diubah di `.env`. |
| 8 | Matikan queue worker, kumpulkan tugas | **Belum diuji langsung** | Test `QueueReliabilityTest` dalam suite memverifikasi listener notifikasi diproses melalui queue dan retry eksplisit. Worker tidak dimatikan dalam uji runtime ini. |

## BUILD — Perapian akhir
### 1. Pekerjaan dan Temuan Audit

1. Form **Hapus Pendaftaran** di halaman detail course sekarang meminta konfirmasi browser. Jika pengguna membatalkan, nilai `false` dari `confirm()` membatalkan submit; route, method, dan proses penghapusan tetap sama.
2. Tombol `Download` pada monitoring submission diganti menjadi `Unduh`. Label status di halaman course dan assignment diterjemahkan sebagai label tampilan (`Draf`, `Aktif`, `Diarsipkan`, `Dipublikasikan`), dan `Role` pada daftar pengguna menjadi `Peran`. Nilai status dan role yang disimpan, filter, key, serta route tidak diubah. Tidak ditemukan Feature Test yang memakai `assertSee()` untuk label-label yang diganti.
3. Empty state yang diminta sudah memakai `.empty-state` dan kondisi collection kosong:
   - Daftar courses, users, dan assignments tidak merender tabel saat collection kosong.
   - Detail course menampilkan pesan saat tidak ada mahasiswa.
   - Daftar materials menampilkan pesan saat tidak ada materi.
   - Hak akses tombol tetap menggunakan guard yang sudah ada; tidak ada empty state baru yang ditambahkan.
4. Audit CSS menemukan teks yang sangat panjang dapat memengaruhi ukuran flex item dan judul/link. `app.css` kini mengizinkan pemenggalan teks panjang dan ukuran minimum flex yang lebih aman. Pada layar kecil, jarak navbar dipadatkan dan badge peran disembunyikan agar area tombol navigasi tidak terlalu lebar. Tabel tetap menggunakan pembungkus dengan scroll horizontal.

### 2. File yang Diubah

- `lms/resources/views/courses/show.blade.php` — konfirmasi hapus enrollment dan label status.
- `lms/resources/views/dosen/submissions/index.blade.php` — label `Unduh`.
- `lms/resources/views/courses/index.blade.php` — label status tampilan.
- `lms/resources/views/assignments/index.blade.php` — label status tampilan.
- `lms/resources/views/users/index.blade.php` — label `Peran`.
- `lms/resources/css/app.css` — pemenggalan teks panjang dan penyesuaian navbar mobile.
- `docs/Minggu-15/minggu-15-farras.md` — catatan checkpoint dan hasil audit.

### 3. Hasil Verifikasi

Perintah berikut dijalankan dari `lms/` setelah perubahan:

| Pengujian | Hasil | Keterangan |
|---|---|---|
| `npm run build` | **Lulus** | Vite berhasil membangun asset produksi. |
| `./vendor/bin/pint --test` | **Gagal** | Menemukan pelanggaran format pada banyak file PHP yang tidak diubah dalam tugas ini, termasuk `CourseController.php`. Tidak menjalankan Pint untuk memperbaiki semua file agar tidak menyentuh perubahan di luar scope. |
| `php artisan test` | **Gagal sebagian** | **218 passed, 2 failed (914 assertions)**. Kegagalan yang sama sudah ada pada baseline sebelum perubahan. |
| Empty state | **Audit kode; uji terbatas** | Conditional empty state ditemukan untuk courses, mahasiswa course, materials, users, dan assignments. Test course tanpa mahasiswa pada halaman monitoring lulus. `migrate:fresh` tidak dijalankan. |
| Teks panjang | **Audit CSS** | Aturan pembungkusan sudah ditambahkan, tetapi belum diuji secara visual dengan input 200 karakter. |
| Mobile 360–390px | **Audit CSS** | Aturan breakpoint dan scroll tabel diperiksa; pengujian visual belum dilakukan. |

### 4. Kendala dan Hal yang Belum Diselesaikan

- Dua test yang gagal adalah `SecurityMatrixCoverageTest::test_unenrolled_student_cannot_view_another_course_detail` dan `WeekFiveIdorTest::test_course_show_denies_a_lecturer_who_does_not_teach_it`. Keduanya mendapat HTTP 200, bukan 403, karena perubahan lokal pada `CourseController.php` mengomentari `Gate::authorize('view', $course)`. Ini berpotensi melemahkan otorisasi. File tersebut tidak diubah agar perubahan lokal tetap terjaga; perlu dipulihkan/diperiksa oleh pemilik perubahan sebelum PR.
- `Pint --test` gagal pada file legacy di luar file tugas. Perapian massal tidak dilakukan.
- Empty state melalui `migrate:fresh`, uji tampilan 200 karakter, viewport HP secara visual, request `/dashboard` tanpa autentikasi, dan skenario worker mati belum dijalankan. Hasilnya tidak diklaim berhasil.

**Status checkpoint:** Perbaikan dalam scope sudah diterapkan. Verifikasi penuh belum bersih karena kegagalan otorisasi yang berasal dari perubahan lokal, temuan Pint pada file lain, dan pengujian visual/runtime yang belum dilakukan.
