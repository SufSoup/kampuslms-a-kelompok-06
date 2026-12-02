
# Dokumentasi Integrasi Proyek KampusLMS

## 1. Pendahuluan

Dokumentasi ini mencatat hasil pemeriksaan integrasi dan pengujian akhir aplikasi KampusLMS pada Minggu 15. Pemeriksaan dilakukan untuk memastikan fitur utama berjalan dengan baik, hak akses sesuai peran pengguna, serta proses pengumpulan tugas, penilaian, dan notifikasi dapat berjalan sebagaimana mestinya.

Pengujian yang dicatat pada dokumen ini merupakan pengujian lokal. Pengujian integrasi menyeluruh pada lingkungan produksi Railway dicatat terpisah dan belum dinyatakan selesai.


## 2. Hasil Pengujian Otomatis

Pengujian dilakukan menggunakan perintah:

`php artisan test`

Hasil pengujian terakhir setelah penggabungan PR Ikhsan:

- Total test berhasil: 221.
- Total assertions: 919.
- Test gagal: 0.
- Durasi pengujian: 12,47 detik.

Pengujian mencakup beberapa bagian, antara lain:

- API dan autentikasi.
- Pengelolaan mata kuliah dan enrollment.
- Pengumpulan dan pengunduhan tugas.
- Penilaian dan rekap nilai.
- Hak akses pengguna dan pencegahan IDOR.
- Notifikasi dan Queue.
- Dashboard, pencarian, dan pagination.
- Pengelolaan file serta performa query.


## 3. Pemeriksaan Pengumpulan Tugas

Pengujian `StudentSubmissionUploadTest` menghasilkan 9 test berhasil dengan 27 assertions.

Skenario yang diperiksa:

1. Mahasiswa yang terdaftar dapat mengunggah file PDF.
2. Pengumpulan ulang memperbarui data dan mengganti file sebelumnya.
3. Mahasiswa yang tidak terdaftar tidak dapat mengunggah tugas.
4. Tugas berstatus draft tidak menerima pengumpulan.
5. Ekstensi atau MIME file yang tidak diizinkan ditolak.
6. File yang melebihi batas ukuran ditolak.
7. Pengumpulan terlambat ditolak ketika `allow_late` bernilai false.
8. Pengumpulan terlambat diterima dan ditandai terlambat ketika `allow_late` bernilai true.
9. Pemilik submission dan dosen yang berwenang dapat mengunduh file.

## 4. Pemeriksaan Rekap Nilai dan Kondisi Kosong

Pemeriksaan dilakukan pada halaman rekap nilai dosen.

Hasil pemeriksaan menunjukkan bahwa:

- Halaman menampilkan pesan ketika belum ada submission.
- Daftar submission ditampilkan ketika data tersedia.
- Akses rekap nilai dibatasi untuk dosen yang berwenang.
- Mahasiswa hanya dapat melihat rekap nilai miliknya sendiri.

Test tambahan untuk kondisi mata kuliah tanpa submission telah ditambahkan pada `GradingWebTest`.

Hasil pengujian `GradingWebTest` adalah 15 test berhasil dengan 68 assertions.

## 5. Pemeriksaan Queue dan Notifikasi

Pemeriksaan Queue dilakukan secara manual pada lingkungan lokal dengan konfigurasi `QUEUE_CONNECTION=database`.

Skenario yang diperiksa:

1. Worker Queue dihentikan.
2. Dosen membuat tugas sehingga pekerjaan notifikasi masuk ke antrean.
3. Mahasiswa tetap dapat melakukan pengumpulan tugas ketika worker belum berjalan.
4. Worker dijalankan menggunakan `php artisan queue:work --stop-when-empty`.
5. Pekerjaan notifikasi tugas berhasil diproses.
6. Dosen memberikan nilai ketika worker dihentikan.
7. Setelah worker dijalankan kembali, notifikasi nilai berhasil diproses.

Hasil pemeriksaan menunjukkan bahwa aplikasi tetap dapat menerima aktivitas pengumpulan tugas saat pekerjaan notifikasi masih berada dalam antrean. Notifikasi diproses setelah Queue Worker dijalankan kembali.

Catatan: proses pengumpulan tugas tidak secara langsung mengirim notifikasi melalui Queue. Pengujian ini memastikan aktivitas pengumpulan tetap berjalan ketika antrean notifikasi lain masih tertunda.

Pemeriksaan ini dilakukan secara lokal, bukan pada Railway.

## 6. Pemeriksaan Tampilan dan Pagination

Pemeriksaan tampilan dilakukan secara manual pada aplikasi lokal menggunakan beberapa akun dengan peran berbeda.

Hasil pemeriksaan:

- Dashboard admin dapat ditampilkan.
- Daftar mata kuliah menampilkan data yang tersedia.
- Daftar pengguna memiliki pagination.
- Daftar tugas dosen memiliki pagination.
- Halaman detail mata kuliah menampilkan pesan ketika belum tersedia materi.
- Halaman rekap nilai menampilkan pesan ketika belum ada submission.

Pemeriksaan ini merupakan pengecekan tampilan dan alur dasar secara lokal, bukan pengujian menyeluruh untuk seluruh halaman dan ukuran layar.

## 7. Status Integrasi Produksi

Integrasi menyeluruh pada Railway belum dinyatakan selesai.

Pengujian alur produksi yang masih perlu dilakukan setelah perubahan anggota kelompok lain digabungkan dan diterapkan meliputi:

1. Admin membuat mata kuliah, menetapkan dosen, dan mendaftarkan mahasiswa.
2. Dosen mengunggah materi dan membuat tugas.
3. Memastikan notifikasi diterima oleh mahasiswa yang terdaftar.
4. Memeriksa pengumpulan tepat waktu, terlambat, dan mahasiswa yang tidak mengumpulkan.
5. Dosen memantau dan memberikan nilai.
6. Mahasiswa menerima notifikasi nilai dan melihat rekap nilai.
7. Admin memeriksa statistik dashboard.

Pemeriksaan keamanan produksi, termasuk konfigurasi debug, akses file submission, dan pengujian IDOR, juga perlu diverifikasi kembali sesuai rencana integrasi kelompok.


## 8. Kesimpulan

Berdasarkan pengujian lokal terakhir setelah penggabungan PR Ikhsan, aplikasi KampusLMS berhasil menjalankan 221 test dengan 919 assertions tanpa kegagalan.

Pemeriksaan manual terhadap pengumpulan tugas, Queue Worker, notifikasi, rekap nilai, dashboard, dan pagination juga telah dilakukan pada lingkungan lokal.

Namun, hasil tersebut belum menjadi bukti bahwa seluruh alur integrasi produksi di Railway telah selesai. Pengujian produksi akan dilanjutkan setelah perubahan dari anggota kelompok lain tersedia pada lingkungan tersebut.