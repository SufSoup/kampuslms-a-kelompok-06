# Dokumentasi Integrasi Proyek KampusLMS

## 1. Pendahuluan

Dokumentasi ini mencatat hasil pemeriksaan integrasi dan pengujian akhir aplikasi KampusLMS pada Minggu 15. Pemeriksaan dilakukan untuk memastikan fitur utama berjalan dengan baik, hak akses sesuai peran pengguna, serta proses pengumpulan tugas, penilaian, dan notifikasi dapat berjalan sebagaimana mestinya.

Pengujian dilakukan pada dua lingkungan, yaitu lingkungan lokal dan server produksi Railway. Hasil kedua lingkungan dicatat secara terpisah agar tidak mencampurkan hasil pengujian otomatis lokal dengan hasil pengujian langsung di server produksi.

## 2. Hasil Pengujian Otomatis

Pengujian dilakukan menggunakan perintah:

`php artisan test`

Hasil pengujian lokal pada 3 Desember 2026 setelah sinkronisasi ke commit `1ca0086`:

- Total test berhasil: 223.
- Total assertions: 932.
- Test gagal: 0.
- Durasi pengujian: 137,42 detik.

Run tersebut menggunakan SQLite in-memory dan mencakup `ManualPerformanceBenchmarkTest.php` yang belum dilacak Git pada workspace saat test berjalan. Hasil ini adalah bukti lokal pada worktree tersebut, bukan hasil CI GitHub Actions atau hasil pengujian terhadap commit bersih. Status CI terbaru belum diverifikasi.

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

Pemeriksaan lokal ini berbeda dari pengujian Queue Worker di Railway yang dijelaskan pada bagian 7.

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

## 7. Hasil Pengujian Integrasi Produksi Railway

Pengujian integrasi dilakukan secara langsung pada server produksi KampusLMS:

`https://kampuslms-a-kelompok-06-production.up.railway.app/`

Pengujian menggunakan akun Admin, Dosen, dan Mahasiswa serta mata kuliah khusus pengujian integrasi Week 15.

### 7.1 Persiapan mata kuliah

- Admin berhasil membuat mata kuliah pengujian.
- Dosen pengampu berhasil ditetapkan.
- Mahasiswa pengujian berhasil didaftarkan ke mata kuliah.
- Dosen berhasil mengunggah materi.
- Dosen berhasil membuat tugas pengujian.

### 7.2 Notifikasi tugas

- Tugas berhasil muncul pada daftar tugas mahasiswa.
- Notifikasi tugas berhasil diterima mahasiswa setelah Queue Worker dijalankan oleh anggota kelompok.
- Mahasiswa dapat melihat tugas dari daftar tugas.

Catatan: notifikasi belum menyediakan navigasi langsung menuju halaman tugas. Mahasiswa perlu membuka tugas melalui daftar tugas.

### 7.3 Pengumpulan tugas

Pengujian dilakukan terhadap beberapa kondisi:

- Pengumpulan tepat waktu berhasil dilakukan dan submission tersimpan.
- Pengumpulan terlambat dengan `allow_late = true` berhasil diterima dan ditandai terlambat.
- Mahasiswa yang tidak mengumpulkan tugas ditampilkan dengan status Belum Mengumpulkan.

### 7.4 Pemantauan dan penilaian

- Dosen berhasil melihat submission mahasiswa.
- Dosen berhasil memberikan nilai.
- Nilai yang diberikan dosen berhasil ditampilkan pada rekap nilai mahasiswa.
- Angka nilai pada rekap mahasiswa sesuai dengan nilai yang diberikan dosen.

### 7.5 Notifikasi nilai

- Mahasiswa berhasil menerima notifikasi setelah dosen memberikan nilai.
- Nilai dapat diperiksa melalui halaman rekap nilai.

Catatan: isi notifikasi belum menjelaskan secara tegas bahwa tugas sudah dinilai.

### 7.6 Pemeriksaan dashboard admin

- Dashboard Admin berhasil dibuka.
- Jumlah mata kuliah dan tugas bertambah setelah aktivitas pengujian dilakukan.

Hasil ini menunjukkan bahwa data aktivitas pengujian tercermin pada statistik dashboard yang diperiksa.

## 8. Pemeriksaan Keamanan

Pemeriksaan keamanan dilakukan untuk memeriksa konfigurasi produksi, akses file, dan pengujian hak akses.

### 8.1 Konfigurasi APP_DEBUG

Pemeriksaan pada Railway Variables menunjukkan:

`APP_DEBUG=false`

Hasil: konfigurasi debug pada server produksi sudah dinonaktifkan.

### 8.2 Akses file .env

Perintah yang digunakan:

`curl -I https://kampuslms-a-kelompok-06-production.up.railway.app/.env`

Hasil:

`HTTP/1.1 404 Not Found`

Hasil tersebut menunjukkan file `.env` tidak dapat diakses melalui URL publik yang diperiksa.

### 8.3 Akses file submission tanpa login

Perintah yang digunakan:

`curl -s -o NUL -w "HTTP Status: %{http_code}\nRedirect: %{redirect_url}\n" https://kampuslms-a-kelompok-06-production.up.railway.app/submissions/1/download`

Hasil:

- HTTP Status: 302
- Redirect: halaman login KampusLMS.

Hasil tersebut menunjukkan pengguna yang belum login diarahkan ke halaman login ketika mencoba mengakses URL download submission yang diperiksa.

### 8.4 Pengujian hak akses dan IDOR

Pengujian otomatis dilakukan menggunakan perintah:

`php artisan test --filter=SecurityMatrixCoverageTest`

Hasil:

- 5 test berhasil.
- 24 assertions.
- 0 test gagal.

Skenario yang diperiksa:

1. Mahasiswa terdaftar dapat melihat detail mata kuliah.
2. Mahasiswa yang tidak terdaftar tidak dapat melihat mata kuliah lain.
3. Admin dapat mengakses pengelolaan pengguna dan mata kuliah.
4. Pengguna non-admin tidak dapat mengakses halaman pengelolaan admin.
5. Role pengguna tidak dapat diubah melalui mass assignment.

Catatan: pengujian IDOR tersebut dijalankan secara lokal, bukan melalui permintaan langsung ke Railway. Hasilnya tidak menyatakan bahwa seluruh endpoint pada matriks keamanan produksi telah diperiksa.

## 9. Temuan Selama Pengujian Integrasi

Selama pengujian produksi ditemukan dua hal terkait proses notifikasi:

1. **Notifikasi pengumpulan tugas:** ketika mahasiswa mengumpulkan tugas, submission berhasil tersimpan dan dapat dilihat dosen. Namun, dosen tidak menerima notifikasi otomatis bahwa mahasiswa telah mengumpulkan tugas.

2. **Kejelasan notifikasi nilai:** notifikasi setelah dosen memberikan nilai berhasil diterima mahasiswa, tetapi isi pesannya belum menjelaskan secara tegas bahwa tugas sudah dinilai. Nilai tetap dapat diperiksa melalui halaman rekap nilai.

Temuan tersebut dicatat sebagai hasil pengujian dan bahan evaluasi. Pengujian integrasi ini tidak mencakup penambahan fitur baru untuk memperbaiki temuan tersebut.

## 10. Kesimpulan

Berdasarkan pengujian otomatis lokal pada worktree tanggal 3 Desember 2026, aplikasi KampusLMS menjalankan 223 test dengan 932 assertions tanpa kegagalan. Run ini mencakup satu test benchmark lokal yang belum dilacak Git; hasilnya tidak dinyatakan sebagai status CI.

Pengujian integrasi pada server produksi Railway juga telah dilakukan terhadap alur pembuatan mata kuliah, pengunggahan materi, pembuatan tugas, notifikasi tugas, pengumpulan tepat waktu dan terlambat, pemantauan submission, penilaian, notifikasi nilai, rekap nilai, serta statistik dashboard Admin.

Pemeriksaan keamanan menunjukkan `APP_DEBUG=false`, akses file `.env` menghasilkan HTTP 404, dan akses file submission tanpa login diarahkan ke halaman login. Pengujian IDOR otomatis secara lokal menghasilkan 5 test berhasil dengan 24 assertions.

Selain hasil yang berhasil, ditemukan dua hal terkait notifikasi pengumpulan tugas dan kejelasan notifikasi nilai. Temuan tersebut dicatat sebagai bahan evaluasi integrasi proyek.

Dengan demikian, pengujian alur utama integrasi Week 15 dan pemeriksaan keamanan yang telah disebutkan sudah dilakukan. Hasil pengujian tetap dibedakan berdasarkan lingkungan lokal dan produksi agar dokumentasi sesuai dengan bukti yang diperoleh.