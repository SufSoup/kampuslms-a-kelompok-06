# Catatan Minggu 15 — Integrasi Proyek & Perapian Akhir

- **Nama:** Muhammad Ikhsyan
- **NIM:** 10241049
- **Kelompok:** Kelompok 06 (Kelas A)
- **Branch:** `ikhsyan`
- **Fokus Tugas:** Error pages (`419`, `500` standalone, penyeragaman `403`/`404`), `APP_TIMEZONE=Asia/Jakarta` & konsistensi format tanggal, penghapusan kode mati (`shared.` & `// TODO`), audit `dd()`/`dump()`/`console.log` & Pint, serta uji READ–BREAK–FIX–BUILD.

---

## 0. Sinkronisasi Baseline & Branch

1. Hasil `git fetch origin --prune` dan `git rev-list --left-right --count origin/dev...origin/main` menunjukkan **`8  2`** (`origin/dev` lebih *ahead* dengan 8 commit dibanding `origin/main`).
2. Branch `ikhsyan` di-fast-forward merge ke `origin/dev` (`f11c052..4ac7eae`) sehingga seluruh hasil Minggu 14 tim (`docs/debugging.md` dan `docs/Minggu-14/*`) terbawa di workspace.
3. Baseline test sebelum perubahan Minggu 15: `php artisan test` → **215 passed (875 assertions)**.

---

## 1. READ — Membaca Kode Anggota Lain (Pasangan: Muhammad Farraz Kanz)

Fokus kode yang dipelajari adalah alur pengelolaan materi dan validasi unggah berkas pada modul milik Farraz:

- **Controller (`lms/app/Http/Controllers/MaterialController.php`):**
  - Seluruh aksi (`index`, `create`, `store`, `show`, `download`, `edit`, `update`, `destroy`) diawali `Gate::authorize(...)` terhadap `MaterialPolicy`.
  - `store()` mengisi atribut lewat `materialAttributes($request->validated())`, mengaitkan `course()` dan `uploader()` dari `$request->user()` (bukan input form), lalu menyimpan berkas upload ke disk privat `local` (`storage/app/private/materials`) via `attachUploadedFile()` yang mengisi `file_path`, `original_name`, `file_size`, dan `mime_type`.
  - `download()` memeriksa `$material->type === 'file' && $material->file_path && Storage::disk('local')->exists($material->file_path)` (`abort_unless(..., 404)`) lalu mengunduh via `Storage::disk('local')->download(...)` memakai `original_name`.
  - `update()` menyimpan `$oldFilePath` sebelum `save()`, dan hanya memanggil `deleteStoredFile($oldFilePath)` **setelah** `$material->save()` berhasil agar berkas lama tidak hilang jika simpan DB gagal (atau saat tipe berubah dari `file` menjadi `link`).
- **Form Request (`StoreMaterialRequest.php` & `UpdateMaterialRequest.php`):**
  - `type` divalidasi `Rule::in(['file', 'link'])`.
  - `external_url` wajib (`Rule::requiredIf`) jika `type === 'link'`, berformat `url`, maks 255 karakter.
  - `file` divalidasi `mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,zip`, maks `20480` KB (20 MB). Pada `StoreMaterialRequest`, `file` wajib saat `type === 'file'`; pada `UpdateMaterialRequest`, `file` wajib saat `type === 'file' && ! $this->route('material')?->file_path` sehingga edit metadata/judul materi bertipe berkas tidak memaksa unggah ulang jika berkas sudah ada.
- **Policy & Model Lifecycle (`MaterialPolicy.php`, `Material.php`, `CourseController.php`):**
  - `MaterialPolicy` mengizinkan `admin` penuh, membatasi `dosen` pada mata kuliah yang diampu (`$course->lecturer_id === $user->id`), dan membatasi `mahasiswa` hanya `viewAny`/`view` pada mata kuliah yang di-enroll (`$course->students()->whereKey($user->id)->exists()`).
  - `Material::booted()` mendaftarkan event `deleting` untuk menghapus berkas fisik dari `Storage::disk('local')` (dilempari `RuntimeException` jika gagal hapus) serta `saved`/`deleted` untuk menginvalidasi `DashboardCache`. Pada penghapusan mata kuliah, `CourseController::destroy()` memanggil `$course->materials()->chunkById(100, ...)` agar event `deleting` tiap `Material` ikut terpanggil sebelum *cascade delete*.
- **Cakupan Test (`lms/tests/Feature/MaterialWebCrudTest.php`):**
  - Menguji jalur CRUD lengkap dosen (upload file, download, ganti file → file lama terhapus, ubah ke link → file lama terhapus, hapus materi), penolakan dosen lain (`403`), pembatasan mahasiswa (`view` boleh, `create` ditolak `403`), routing `admin.*`, validasi `external_url` & `file`, serta cleanup berkas privat saat hapus.

**Catatan & Pertanyaan Terbuka Hasil READ:**
1. Pada `MaterialController.php:48` di `store()`, terdapat baris `elseif (($validated['type'] ?? null) === 'link')`, padahal variabel `$validated` tidak di-assign di `store()` (berbeda dengan `update()` baris 101 yang menetapkan `$validated = $request->validated()`). Baris tersebut tetap aman karena record baru memang bernilai `null` pada kolom berkas dan `$material->fill($this->materialAttributes($request->validated()))` sudah men-set `external_url`, namun layak dicatat saat diskusi pasangan dengan Farraz.
2. Pertanyaan wawancara yang siap dijawab: *Mengapa berkas materi disimpan di disk `local` (privat) bukan `public`?* Agar unduhan tidak dapat diakses langsung melalui URL publik `/storage/...` tanpa melewati middleware `auth` dan `Gate::authorize('view', $material)`.

---

## 2. BREAK — Uji Ketahanan Lokal (Hasil Jujur)

Seluruh skenario berikut dicatat sesuai hasil eksekusi nyata vs audit/kendala lingkungan:

| # | Skenario BREAK | Status Pelaksanaan | Hasil Aktual / Observasi |
|---|---|---|---|
| **1** | `migrate:fresh` tanpa seeder, cek empty state `notifications/index` & `dashboard` | **Dijalankan nyata** *(SQLite terisolasi `scratch/break_empty.sqlite`)* | 1) Setelah `php artisan migrate:fresh --force` (0 user), akses `/dashboard` tanpa login langsung redirect `302` ke `/login`.<br>2) Dengan 3 akun minimal (0 mata kuliah, 0 materi, 0 tugas, 0 notifikasi):<br>- `dashboard` **Admin** (`200`): menampilkan stat card bernilai `0` dan card `Panduan Pengelolaan Sistem`.<br>- `dashboard` **Dosen** (`200`): menampilkan `.empty-state` `"Belum ada mata kuliah yang ditugaskan kepada Anda."`.<br>- `dashboard` **Mahasiswa** (`200`): menampilkan dua `.empty-state` (`"Anda belum terdaftar di mata kuliah mana pun."` dan `"Tidak ada tugas aktif dengan tenggat yang akan datang."`).<br>- `notifications/index` (semua peran, `200`): menampilkan `.empty-state` `"Belum ada notifikasi."`. |
| **5** | Cek tampilan halaman dari layar HP (`360px–390px`) | **Terhalang di Chrome DevTools + Audit CSS** | Upaya uji visual otomatis di viewport `375x812` lewat subagent browser gagal terhubung karena Chrome remote debugging tidak aktif (`DevToolsActivePort` tidak ditemukan di profil Chrome lokal).<br>**Hasil audit `lms/resources/css/app.css`:** `@media (max-width: 900px)` dan `@media (max-width: 640px)` menyembunyikan `.nav-links` & `.user-name`, menumpuk `.item-card` vertikal, dan menyesuaikan `.stat-grid` (`minmax(150px, 1fr)`) serta `.course-grid` (`minmax(280px, 1fr)`). **Temuan untuk Farraz:** pada `.navbar-right`, badge peran + tombol `Keluar` + ikon lonceng + `.nav-toggle` berada pada satu baris flex tanpa `flex-wrap`, sehingga pada lebar `360px` berpotensi padat/melebar — perlu dicek langsung di Chrome/HP pada tahap Farraz. Sementara `errors/500.blade.php` standalone memakai `box-sizing: border-box` dan padding responsif `24px`. |
| **6** | Akses `/dashboard` tanpa login | **Dijalankan nyata** *(HTTP kernel & `php artisan serve` lokal)* | Mengembalikan HTTP `302 Found` dengan header `Location` menuju `/login` (`http://127.0.0.1:8000/login`), tidak memunculkan error 500. |
| **7** | Ubah `APP_TIMEZONE` dan periksa tampilan tanggal | **Dijalankan nyata** *(uji runtime multi-timezone + `ErrorPageTest`)* | Untuk payload notifikasi ISO UTC `2030-05-10T10:30:00+00:00` di `/notifications`:<br>- `APP_TIMEZONE=Asia/Jakarta` → `Batas waktu: 10 May 2030 17:30`<br>- `APP_TIMEZONE=Asia/Makassar` → `Batas waktu: 10 May 2030 18:30`<br>- `APP_TIMEZONE=UTC` → `Batas waktu: 10 May 2030 10:30`<br>**Catatan teknis:** Kolom `DATETIME` (`assignments.due_at`, `submissions.submitted_at`, `grades.graded_at`) di SQLite/MySQL menyimpan waktu tanpa offset, sehingga `APP_TIMEZONE=Asia/Jakarta` harus aktif konsisten di `.env`/Railway; sedangkan payload JSON notifikasi menyimpan ISO-8601 sehingga konversi `->timezone(config('app.timezone'))` di Blade krusial agar tidak tampil dalam UTC mentah. |

---

## 3. FIX & BUILD — Perubahan yang Dikerjakan

### 3.1 Halaman Error Kustom (`lms/resources/views/errors/` & `lms/tests/Feature/ErrorPageTest.php`)
- **Baru — `419.blade.php`:** Memakai `<x-layout title="419 — Sesi Berakhir">`, pesan formal dengan sapaan `"Anda"`, dan tautan `route('home')` (`Kembali ke Beranda`).
- **Baru — `500.blade.php`:** HTML & CSS *standalone* **tanpa `<x-layout>`**, tanpa `<x-icon>`, tanpa `@vite`, tanpa query DB/`auth()`/`session()`, tanpa stack trace/detail exception, dan tautan kembali ke `/`. Ini mencegah error beruntun apabila error 500 dipicu gangguan koneksi database (karena `components/layout.blade.php:56` memanggil `auth()->user()->unreadNotifications()->count()`).
- **Diseragamkan — `403.blade.php` & `404.blade.php`:** Mengganti `url('/')` menjadi `route('home')`, serta mengubah `"kamu"` menjadi `"Anda"` dan `"Kembali ke beranda"` menjadi `"Kembali ke Beranda"` pada `404.blade.php`.
- **Baru — `tests/Feature/ErrorPageTest.php`:** 5 test (42 assertions) memverifikasi respons `404`, `403`, `419` (lewat `ExceptionHandler` dengan `TokenMismatchException`), `500` (standalone check + tanpa kebocoran pesan `SQLSTATE`/rahasia), serta konversi zona waktu dan pembersihan teks UTS di `dashboard` & `notifications/index`.

### 3.2 Zona Waktu `Asia/Jakarta`, Format Tanggal, & Pembaruan Teks Dashboard
- `lms/config/app.php:68`: `'timezone' => env('APP_TIMEZONE', 'Asia/Jakarta'),`.
- `lms/.env.example`: Menambahkan `APP_TIMEZONE=Asia/Jakarta`.
- `lms/resources/views/notifications/index.blade.php`: Mengurai `$dueAt` via `\Carbon\Carbon::parse($dueAt)->timezone(config('app.timezone'))->format('d M Y H:i')` (dengan fallback aman jika string non-tanggal) serta menampilkan `created_at` dalam `config('app.timezone')` format `d M Y H:i`.
- `lms/resources/views/dashboard.blade.php`:
  - Baris 60–61: Memperbarui `"Panduan Ujian Tengah Semester (UTS)"` / `"Alur demo UTS Admin:"` menjadi `"Panduan Pengelolaan Sistem"` / `"Alur pengelolaan mata kuliah oleh Admin:"`.
  - Baris 185: Menyeragamkan format `Tenggat` dari `d M Y, H:i` menjadi `d M Y H:i` dalam `config('app.timezone')`.

### 3.3 Pembersihan Kode Mati, Komentar Usang, & Pint
- `lms/routes/web.php`: Menghapus grup route kosong `shared.` (`// Placeholder untuk route yang diakses admin maupun dosen`).
- Form Request (`UpdateUserRequest.php`, `StoreUserRequest.php`, `StoreCourseRequest.php`, `UpdateCourseRequest.php`): Menghapus 4 komentar usang `// TODO: Implementasi Policy pada minggu 7.` (dan merapikan baris akhir EOF untuk Pint).
- Pemindaian `git grep -n -E "\bdd\s*\(|\bdump\s*\(|console\.log|var_dump\s*\(|print_r\s*\(" -- lms/app lms/resources lms/routes`: **0 temuan**.
- **Pint check:**
  - Sesuai kesepakatan prinsip **Ponytail** (agar tidak menyentuh 55 berkas lama dari minggu 1–14 di luar lingkup dan menghindari konflik merge paralel), `./vendor/bin/pint` dijalankan khusus pada seluruh berkas PHP yang diubah/ditambah (`config/app.php`, `routes/web.php`, 4 Form Requests, `tests/Feature/ErrorPageTest.php`) → **`{"tool":"pint","result":"passed"}`**.
  - *(Catatan jujur: jika `./vendor/bin/pint --test` dijalankan tanpa argumen ke seluruh folder `lms/`, saat ini masih ada temuan style bawaan pada berkas lama lintas modul yang memang tidak disentuh di PR ini.)*

---

## 4. Verifikasi Akhir

Seluruh perintah verifikasi berikut dijalankan **setelah edit terakhir** di direktori `lms/`:

1. `php artisan route:list --except-vendor` → **94 routes**, nol rute `shared.`.
2. `./vendor/bin/pint --test config/app.php routes/web.php app/Http/Requests/UpdateUserRequest.php app/Http/Requests/StoreUserRequest.php app/Http/Requests/StoreCourseRequest.php app/Http/Requests/UpdateCourseRequest.php tests/Feature/ErrorPageTest.php` → **`{"tool":"pint","result":"passed"}`**.
3. `php artisan test --filter=ErrorPageTest` → **5 passed (42 assertions)**.
4. `php artisan test` (full suite) → **220 passed (917 assertions)** dalam 36.02s, 0 failed.

---

## 5. Checkpoint Minggu 15 — Ringkasan Siap Interview

1. **Mengapa `500.blade.php` wajib standalone tanpa `<x-layout>`?**  
   Karena `components/layout.blade.php` memanggil `auth()->user()->unreadNotifications()->count()`. Jika error 500 terjadi akibat database down atau konfigurasi sesi rusak, merender `<x-layout>` akan memicu exception kedua dan menghasilkan halaman error mentah framework.
2. **Mengapa `notifications/index.blade.php` butuh `Carbon::parse($dueAt)->timezone(config('app.timezone'))`?**  
   Karena `NewAssignmentNotification` menyimpan `due_at` ke kolom JSON `notifications.data` memakai `toIso8601String()` (berisi offset asal, mis. UTC `+00:00`). Tanpa konversi `->timezone(config('app.timezone'))`, tampilannya tetap ISO UTC mentah alih-alih `d M Y H:i` WIB (`Asia/Jakarta`).
3. **Jelaskan satu fitur yang bukan tulisan Anda (`MaterialController` milik Farraz):**  
   Alur CRUD materi di `MaterialController`, pemisahan aturan validasi `file` vs `link` di `StoreMaterialRequest` & `UpdateMaterialRequest` (`Rule::requiredIf`), pembatasan akses di `MaterialPolicy`, serta lifecycle cleanup berkas privat pada disk `local` saat update maupun delete (`Material::booted()` `deleting` hook).
