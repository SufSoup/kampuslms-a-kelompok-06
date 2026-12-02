
# Laporan Minggu 15 - Syahid

**Nama:** Muhammad Syahid Ridho  
**Kelompok:** 06  
**Kelas:** A  
**Minggu:** 15 - Integrasi Proyek dan Perapian Akhir

## 1. Tujuan Pekerjaan

Pada Minggu 15, pekerjaan difokuskan pada pemeriksaan integrasi aplikasi KampusLMS, pengujian fitur yang sudah tersedia, serta pencatatan hasil pemeriksaan. Fokus pekerjaan bukan menambahkan fitur baru, melainkan memastikan alur aplikasi berjalan dengan baik dan mengidentifikasi bagian yang masih perlu diverifikasi.

## 2. Pemeriksaan Kondisi Kosong Rekap Nilai

Pemeriksaan dilakukan pada halaman rekap nilai dosen untuk memastikan halaman tetap dapat ditampilkan ketika mata kuliah belum memiliki submission.

Hasil pemeriksaan:

- Halaman menampilkan pesan ketika belum ada submission.
- Tidak ditemukan operasi pembagian yang berpotensi menyebabkan division by zero pada controller maupun tampilan rekap nilai.
- Data submission tetap ditampilkan ketika tersedia.

Sebagai pengujian tambahan, ditambahkan test pada `GradingWebTest` dengan nama:

`test_course_grade_report_shows_empty_state_when_course_has_no_submissions`

Test tersebut berhasil dijalankan.

## 3. Pengujian Deadline Pengumpulan Tugas

Pengujian dilakukan untuk memastikan perilaku pengumpulan tugas sesuai dengan pengaturan `allow_late`.

Skenario yang diuji:

1. Ketika `allow_late` bernilai false, pengumpulan setelah deadline ditolak.
2. Ketika `allow_late` bernilai true, pengumpulan setelah deadline diterima dan ditandai sebagai terlambat.

Hasil pengujian:

- 2 test berhasil.
- 5 assertions berhasil.
- Tidak ada test yang gagal.

## 4. Pemeriksaan Queue Worker dan Notifikasi

Pemeriksaan dilakukan secara manual pada lingkungan lokal menggunakan konfigurasi `QUEUE_CONNECTION=database`.

Skenario pemeriksaan:

1. Queue Worker dihentikan.
2. Dosen membuat tugas sehingga pekerjaan notifikasi masuk ke antrean.
3. Mahasiswa tetap dapat mengumpulkan tugas ketika Queue Worker belum berjalan.
4. Queue Worker dijalankan kembali menggunakan perintah `php artisan queue:work --stop-when-empty`.
5. Notifikasi tugas berhasil diproses dan diterima oleh mahasiswa yang terdaftar.
6. Dosen memberikan nilai ketika Queue Worker dihentikan.
7. Setelah Queue Worker dijalankan kembali, notifikasi nilai berhasil diproses dan diterima mahasiswa.

Hasil pemeriksaan menunjukkan bahwa aktivitas utama aplikasi tetap dapat berjalan ketika pekerjaan notifikasi masih berada dalam antrean.

Pemeriksaan ini dilakukan pada lingkungan lokal, bukan pada Railway.

## 5. Pengujian Otomatis

Pengujian seluruh aplikasi dilakukan menggunakan perintah:

`php artisan test`

Hasil pengujian:

- 216 test berhasil.
- 877 assertions.
- 0 test gagal.
- Durasi: 21,26 detik.

Pengujian khusus yang juga diperiksa:

| Pengujian | Hasil |
|---|---|
| `GradingWebTest` | 15 passed, 68 assertions |
| `StudentSubmissionUploadTest` | 9 passed, 27 assertions |
| Pengujian deadline `allow_late` | 2 passed, 5 assertions |

Pengujian mencakup pengumpulan tugas, penilaian, hak akses, autentikasi, notifikasi, Queue, pagination, dan pengelolaan file.

## 6. Pemeriksaan Tampilan dan Pagination

Pemeriksaan manual dilakukan pada aplikasi lokal menggunakan akun admin, dosen, dan mahasiswa.

Hasil pemeriksaan:

- Dashboard admin dapat ditampilkan.
- Daftar mata kuliah menampilkan data yang tersedia.
- Daftar pengguna memiliki pagination.
- Daftar tugas dosen memiliki pagination.
- Halaman detail mata kuliah menampilkan pesan ketika belum tersedia materi.
- Halaman rekap nilai menampilkan pesan ketika belum ada submission.

Pemeriksaan ini merupakan pengecekan tampilan dan alur dasar secara lokal, bukan pengujian menyeluruh untuk seluruh halaman dan ukuran layar.

## 7. Kegiatan READ

Kegiatan READ bersama Yusuf mengenai Course Enrollment dan File Lifecycle Cleanup belum dilaksanakan pada saat dokumentasi ini dibuat.

Kegiatan tersebut masih perlu dilakukan untuk memahami alur pengelolaan pendaftaran mahasiswa pada mata kuliah serta proses penghapusan file ketika data terkait dihapus.

Hasil pembelajaran akan ditambahkan setelah kegiatan READ dilaksanakan.

## 8. Integrasi Produksi

Pengujian integrasi menyeluruh pada Railway belum dilakukan.

Pemeriksaan produksi masih menunggu perubahan dari anggota kelompok lain selesai digabungkan dan diterapkan pada lingkungan produksi.

Alur yang masih perlu diverifikasi meliputi:

1. Admin membuat mata kuliah, menetapkan dosen, dan mendaftarkan mahasiswa.
2. Dosen mengunggah materi dan membuat tugas.
3. Mahasiswa menerima notifikasi tugas.
4. Mahasiswa melakukan pengumpulan tepat waktu, terlambat, atau tidak mengumpulkan.
5. Dosen memantau dan memberikan nilai.
6. Mahasiswa menerima notifikasi nilai dan melihat rekap nilai.
7. Admin memeriksa statistik dashboard.

## 9. Kesimpulan

Pada Minggu 15, pekerjaan yang telah dilakukan berfokus pada pemeriksaan kondisi kosong rekap nilai, pengujian deadline pengumpulan, simulasi Queue Worker dan notifikasi, serta pemeriksaan tampilan aplikasi.

Pengujian otomatis seluruh aplikasi berhasil dengan 216 test dan 877 assertions tanpa kegagalan.

Kegiatan READ bersama Yusuf dan pengujian integrasi menyeluruh pada Railway masih perlu diselesaikan. Hasil kedua kegiatan tersebut akan ditambahkan setelah benar-benar dilaksanakan.
