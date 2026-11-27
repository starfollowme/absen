# Design Spec: Perbaikan Skema Database, Logic Sistem, dan Keamanan Backend Laravel (Opsi 1)

**Tanggal:** 2026-11-27  
**Status:** Draft (Menunggu Review & Persetujuan)  
**Scope:** `backend/` (Database migrations, Models, Controllers, Services, Routes)  
**Kompatibilitas:** Mempertahankan seluruh kontrak endpoint & payload JSON yang dipakai aplikasi Flutter di `mobile/`.

---

## 1. Intent & Latar Belakang

Backend Laravel (`backend/`) mengalami ketidaksinkronan antara skema database, model, dan controller akibat transisi yang belum selesai dari tabel tunggal `users` ke 3 tabel autentikasi terpisah (`admins`, `gurus`, `murid`), ditambah perubahan kolom (`absensi.user_id` → `guru_id`) dan penambahan fitur `TahunAjaran` / `HibernationService`.

Karena sistem masih dalam tahap uji coba (belum ada data produksi yang harus diselamatkan), pembenahan ini menstabilkan skema database, memperbaiki bug alur kerja web & API, serta menutup celah keamanan autentikasi tanpa mematahkan aplikasi mobile Flutter (`mobile/`).

---

## 2. Goals, Non-Goals & Anti-Goals

### Goals
1. `php artisan migrate:fresh` berjalan bersih tanpa error di MySQL maupun SQLite.
2. Seluruh operasi baca/tulis pada `Absensi`, `Murid`, `Guru`, `Admin`, `Kelas`, dan `TahunAjaran` memakai kolom dan relasi yang benar.
3. Seluruh portal web (`Admin`, `Guru`, `Wali Kelas`, `Murid`) dan API (`auth:sanctum`) bebas dari error kolom hilang, hardcode kelas, atau salah tabel.
4. Siklus ganti tahun ajaran (`HibernationService`) memigrasikan kelas, penugasan wali kelas, dan siswa tanpa tabrakan constraint atau kehilangan password siswa.
5. Menutup celah keamanan login bypass (`murid123`, `guru123`, NIS sebagai password) dan kebocoran endpoint publik `/api/debug-config`.

### Non-Goals
- Mengubah struktur endpoint API atau format JSON response yang dipakai aplikasi Flutter di `mobile/`.
- Mengubah kode Flutter di `mobile/`.
- Mendesain ulang tampilan Blade (sudah selesai pada tahap UI sebelumnya).

### Anti-Goals
- Membiarkan fallback password hardcoded aktif di kode produksi/uji coba.
- Menghapus/mengganti nama field JSON di API sehingga memecah parsing di `mobile/lib/services/api_service.dart`.
- Membuat duplikasi data `Murid` per tahun ajaran yang merusak login berdasarkan `nis`.

---

## 3. Pendekatan yang Dipilih

| Opsi | Ringkasan | Keputusan |
|------|-----------|-----------|
| **Opsi 1 (Dipilih)** | Perbaikan skema, migrasi, model/controller, dan keamanan sambil menjaga kontrak API mobile tetap kompatibel. | **Dipilih oleh user** — menyelesaikan semua akar masalah backend tanpa menyentuh atau mematahkan aplikasi mobile. |
| Opsi 2 | Reset total skema & ubah kontrak API + ubah kode Flutter. | Ditolak — tidak perlu mengubah aplikasi mobile yang sudah ada. |
| Opsi 3 | Tambal cepat bug query `user_id` saja. | Ditolak — menyisakan migrasi rapuh, bug pergantian tahun ajaran, dan celah keamanan. |

---

## 4. Rancangan Perubahan

### 4.1 Database & Migrasi
1. **Perbaikan migrasi existing agar `migrate:fresh` aman:**
   - [2025_09_05_200000_fix_database_relationships.php](file:///c:/Users/irham/Projects/absen/backend/database/migrations/2025_09_05_200000_fix_database_relationships.php): hapus pemakaian `getDoctrineSchemaManager()` (dihapus di DBAL/Laravel modern) dan ganti pengecekan index dengan helper aman; pastikan tidak memaksa index pada `absensi.user_id` jika kolom sudah diganti menjadi `guru_id`.
   - [2025_09_04_114751_remove_tanggal_lahir_from_murid_table.php](file:///c:/Users/irham/Projects/absen/backend/database/migrations/2025_09_04_114751_remove_tanggal_lahir_from_murid_table.php): guard `Schema::hasColumn('murid', 'tanggal_lahir')` sebelum `dropColumn`.
   - [2025_09_07_000003_add_authentication_to_murid_table.php](file:///c:/Users/irham/Projects/absen/backend/database/migrations/2025_09_07_000003_add_authentication_to_murid_table.php): buat kolom `password` nullable saat migrasi (`->nullable()`) agar tidak gagal jika tabel sudah memiliki baris data (aplikasi tetap mewajibkan password saat pembuatan akun baru).
   - *(Keputusan perancang)* **Penanganan tabel legacy `users`:** Tabel `users` tetap dipertahankan di migrasi agar tidak memutus foreign key lama secara tiba-tiba, tetapi seluruh alur aktif admin/guru/murid diarahkan ke `admins`, `gurus`, dan `murid`.
2. **Migrasi baru untuk konsistensi constraint & status kelulusan siswa:**
   - Tambahkan unique constraint `(murid_id, tanggal)` pada tabel `absensi` (mencegah duplikasi absensi harian akibat double-submit/race condition).
   - Ubah constraint unik pada `kelas` menjadi composite unique `(nama_kelas, tahun_ajaran_id)` agar nama kelas yang sama (mis. `XII RPL 1` / `12 RPL 1`) dapat dibuat ulang di tahun ajaran berikutnya saat rollover.
   - Tambahkan kolom `status` pada tabel `murid` (`enum('aktif', 'lulus', 'nonaktif')` default `'aktif'`) untuk menandai siswa kelas 12 yang lulus saat pergantian tahun ajaran tanpa menghapus histori absensinya.
   - Pastikan `absensi.tahun_ajaran_id` tetap memiliki foreign key ke `tahun_ajaran` dan selalu diisi oleh backend.

### 4.2 Model & Relasi
1. **[Absensi.php](file:///c:/Users/irham/Projects/absen/backend/app/Models/Absensi.php):**
   - Ganti `'user_id'` pada `$fillable` menjadi `'guru_id'`.
   - Tambahkan relasi `guru(): BelongsTo` ke `App\Models\Guru`.
   - Perbaiki `statusFromCheckInTime(Carbon $time)`:
     - Bandingkan terhadap `$threshold = $time->copy()->timezone('Asia/Jakarta')->setTime(6, 30, 0);` pada `$checkTime = $time->copy()->timezone('Asia/Jakarta');` agar perbandingan selalu memakai tanggal dan zona waktu WIB yang sama.
   - Perbaiki relasi `waliKelas()` agar mengambil wali kelas dari kelas milik murid (`murid->kelas` → `activeWaliKelasAssignment`), atau hapus ketergantungan relasi `HasOneThrough` yang keliru langsung ke `tahun_ajaran_id`.
2. **[WaliKelasAssignment.php](file:///c:/Users/irham/Projects/absen/backend/app/Models/WaliKelasAssignment.php):**
   - Pastikan seluruh query internal tidak lagi mengandalkan relasi legacy `user()` kecuali sebagai fallback eksplisit.

### 4.3 Perbaikan Controller Web & Service
1. **[Admin/DashboardController.php](file:///c:/Users/irham/Projects/absen/backend/app/Http/Controllers/Admin/DashboardController.php):**
   - Hitung `$totalGuru` dari `Guru::count()` (bukan dari `User::whereHas('roles', ...)`).
   - Scope `totalMurid`, `totalKelas`, `kelasList`, `tingkatList`, `jurusanList`, dan `$kelasQuery` ke tahun ajaran aktif (`TahunAjaran::getActive()`) bila tersedia.
   - Hitung `dengan_wali` dan `tanpa_wali` berdasarkan relasi `activeWaliKelasAssignment` (bukan kolom legacy `kelas.wali_kelas_id`).
2. **[Admin/UserController.php](file:///c:/Users/irham/Projects/absen/backend/app/Http/Controllers/Admin/UserController.php) & views `admin/users/*`:**
   - *(Keputusan perancang)* Arahkan Manajemen User untuk mengelola model **`Admin`** (`admins` + `admin_role` pivot) karena manajemen Guru dan Murid sudah memiliki menu masing-masing (`Admin\GuruController` & `Admin\MuridController`), dan tabel `users` sudah kehilangan kolom `email` & `alamat`.
   - Wajibkan `email` pada validasi `store`/`update` (`required|email|unique:admins,email`) agar cocok dengan kolom `admins.email` (`NOT NULL`), dan tandai field `Email` sebagai wajib di `admin/users/create.blade.php` & `edit.blade.php`.
   - Batasi role yang dikelola di `Admin\UserController` hanya untuk role panel Admin (mis. `super-admin`, tidak lagi menampilkan `guru`/`walikelas`/`siswa`), dan sesuaikan kolom tabel di `admin/users/index.blade.php` (hapus pemanggilan relasi `$user->kelas` / `$user->waliKelas` yang tidak ada di model `Admin`).
   - Map input form `name` ke kolom `Admin.nama` sehingga form tetap bekerja mulus.
3. **[Admin/KelasController.php](file:///c:/Users/irham/Projects/absen/backend/app/Http/Controllers/Admin/KelasController.php):**
   - Perbaiki validasi `nama_kelas` unique agar di-scope per `tahun_ajaran_id` aktif (`Rule::unique('kelas', 'nama_kelas')->where('tahun_ajaran_id', ...)`).
   - Perbaiki eager loading pada `show()` dari `waliKelasAssignments.user` menjadi `waliKelasAssignments.guru`.
4. **[routes/web.php](file:///c:/Users/irham/Projects/absen/backend/routes/web.php):**
   - Ubah middleware grup `admin/assignments` dari `['web', 'auth', 'role:super-admin']` menjadi `['web', 'admin.auth']` (konsisten dengan seluruh rute panel Admin yang memakai guard `admin`).
5. **[Guru/AbsenController.php](file:///c:/Users/irham/Projects/absen/backend/app/Http/Controllers/Guru/AbsenController.php):**
   - Hapus hardcode `Kelas::where('nama_kelas', 'XII RPL 1')->first()`.
   - Ambil daftar kelas yang diampu oleh `Auth::guard('guru')->user()` pada tahun ajaran aktif (dari `activeWaliKelasAssignments` dan `activeMapelAssignments`), dukung parameter `?kelas_id=` pada `index()`, dan validasi kepemilikan kelas di `store()`.
   - Pada `store()`, isi `guru_id => Auth::id()` (bukan `user_id`) dan `tahun_ajaran_id` dari tahun ajaran aktif; filter `riwayat()` berdasarkan kelas-kelas yang diampu guru tersebut (atau siswa di kelasnya).
   - *(Keputusan perancang)* Perbarui view `guru/absen/index.blade.php` seperlunya jika guru mengampu lebih dari 1 kelas (dropdown pilih kelas + pertahankan tampilan jika hanya 1 kelas).
6. **[Walikelas/KelasManagementController.php](file:///c:/Users/irham/Projects/absen/backend/app/Http/Controllers/Walikelas/KelasManagementController.php):**
   - Ganti `Kelas::where('wali_kelas_id', $user->id)` di `getWaliKelasClass()` dengan query ke `WaliKelasAssignment` aktif pada `TahunAjaran::getActive()` untuk `guru_id = $user->id` (menyamakan logic web dengan API `WaliKelasController`).
7. **[Murid/AttendanceController.php](file:///c:/Users/irham/Projects/absen/backend/app/Http/Controllers/Murid/AttendanceController.php):**
   - Ganti seluruh `Absensi::where('user_id', $user->id)` menjadi `Absensi::where('murid_id', $user->id)`.
   - Gunakan kolom `tanggal` untuk filter tanggal (`start_date`, `end_date`) dan pengurutan utama, serta cocokkan status secara konsisten dengan enum (`Hadir`, `Terlambat`, `Sakit`, `Izin`, `Alpha`).
8. **[Murid/ProfileController.php](file:///c:/Users/irham/Projects/absen/backend/app/Http/Controllers/Murid/ProfileController.php) & [murid/profile/index.blade.php](file:///c:/Users/irham/Projects/absen/backend/resources/views/murid/profile/index.blade.php):**
   - Validasi & simpan ke kolom `nama`, `no_telp`, `alamat`, `password` milik tabel `murid` (hapus validasi & update ke kolom `email` / tabel `users` yang tidak dimiliki tabel `murid`).
   - Pastikan pengecekan `current_password` hanya memblokir jika diisi salah, dan mewajibkan `current_password` yang cocok saat mengisi `password` baru.
9. **[HibernationService.php](file:///c:/Users/irham/Projects/absen/backend/app/Services/HibernationService.php) (Ganti Tahun Ajaran, Kenaikan Kelas & Kelulusan):**
   - `migrateClasses()`: menyalin struktur rombel (`10`, `11`, `12`) ke `$currentYearId` sehingga kelas `10` siap diisi murid baru, sedangkan kelas `11` dan `12` siap menampung murid naik kelas.
   - `migrateTeachers()`: kelompokkan berdasarkan `guru_id` (bukan `user_id`), dan petakan setiap `kelas_id` lama ke kelas baru hasil migrasi di `$currentYearId` (berdasarkan `nama_kelas`, `tingkat`, `jurusan`) sebelum membuat `WaliKelasAssignment` tahun baru.
   - `migrateStudents()` *(Aturan Kenaikan Kelas & Kelulusan)*:
     - **Murid Tingkat 10 → Naik ke Tingkat 11**, **Murid Tingkat 11 → Naik ke Tingkat 12**: cari kelas tujuan di `$currentYearId` dengan `tingkat = (int)$oldKelas->tingkat + 1`, `jurusan` yang sama, dan nomor rombel yang sama (mis. `10 PPLG 1` → `11 RPL 1` karena keduanya berjurusan `RPL` nomor rombel `1`), lalu perbarui record `Murid` tersebut ke `kelas_id` baru, `tahun_ajaran_id => $currentYearId`, `status => 'aktif'`, dan `is_hibernated => false`. Dengan meng-update record siswa yang sama (bukan membuat baris duplikat), `nis`, `password`, foto, dan profil siswa tetap terjaga sementara catatan `absensi` tahun lama tetap utuh karena `absensi` menyimpan `tahun_ajaran_id` sendiri.
     - **Murid Tingkat 12 → Lulus (Alumni):** tidak dinaikkan ke kelas baru; tandai `status => 'lulus'` dan `is_hibernated => true` agar tidak muncul di kelas aktif maupun bisa login sebagai siswa aktif, namun riwayat `absensi` tahun-tahun sebelumnya tetap utuh untuk arsip/laporan.
     - **Murid Baru Tingkat 10:** ditambahkan ke kelas tingkat `10` pada tahun ajaran baru melalui fitur `Tambah Murid` atau `Import Excel Murid` setelah tahun ajaran baru aktif.
   - `GuruMapelAssignment`: *(Keputusan perancang)* Saat tahun ajaran dihibernasi (`hibernateAcademicYear()`), nonaktifkan seluruh `GuruMapelAssignment` tahun lama (`is_active = false`), dan **tidak** menyalin jadwal guru mapel secara otomatis ke tahun ajaran baru agar Admin dapat menyusun penugasan mapel baru sesuai jadwal semester/tahun ajaran terbaru.

### 4.4 Perbaikan API & Keamanan (Kompatibel dengan `mobile/`)
1. **[Api/AbsensiController.php](file:///c:/Users/irham/Projects/absen/backend/app/Http/Controllers/Api/AbsensiController.php):**
   - **Otorisasi `absensiManual()` dan `update()`:** *(Keputusan perancang)* Tolak token `Murid` dengan `403 Forbidden`. Izinkan `Admin` atau `Guru` yang memiliki penugasan aktif (`WaliKelasAssignment` atau `GuruMapelAssignment` aktif pada tahun ajaran berjalan) untuk kelas siswa tersebut; tolak guru yang tidak mengampu kelas siswa terkait dengan `403 Forbidden`.
   - Pada `absensiManual()`: ganti `'user_id' => Auth::id()` menjadi `'guru_id' => $user instanceof Guru ? $user->id : null`, serta isi `'tahun_ajaran_id'`, `'waktu_absen'`, dan pakai `Asia/Jakarta`.
   - Pada `uploadBukti()`: isi `'tahun_ajaran_id'` dari tahun ajaran aktif; tangani `updateOrCreate` dengan `tahun_ajaran_id`.
2. **[Api/AuthController.php](file:///c:/Users/irham/Projects/absen/backend/app/Http/Controllers/Api/AuthController.php):**
   - Perbaiki `me()` agar dapat mengenali instance `Admin`, `Guru`, maupun `Murid` (tidak memanggil `$user->load('roles')` pada `Guru`/`Murid`).
3. **Penutupan celah keamanan & kebijakan password awal & status lulus:**
   - Hapus fallback password plaintext (`$request->password === $nisValue`, `$request->password === 'murid123'`, `$request->password === 'guru123'`) di [Api/MuridAuthController.php](file:///c:/Users/irham/Projects/absen/backend/app/Http/Controllers/Api/MuridAuthController.php) dan [Api/WalikelasAuthController.php](file:///c:/Users/irham/Projects/absen/backend/app/Http/Controllers/Api/WalikelasAuthController.php); gunakan `Hash::check()` saja.
   - Blokir login web (`UniversalLoginController`) & API (`AuthController`, `MuridAuthController`) serta `scan` absensi untuk siswa berstatus `lulus` / `nonaktif` (`status !== 'aktif'`).
   - *(Keputusan perancang)* Saat Admin menambah murid baru (`Admin\MuridController::store()`) atau mengimport Excel (`MuridController::importExcel()` / `GuruController::import()`), sistem tetap boleh mengisi **password awal yang langsung di-hash** (`nis` untuk murid baru, atau `password123` jika kolom password kosong pada import guru) tanpa mengubah template Excel atau form `create` yang sudah ada. Begitu user mengganti password-nya, hanya hash password terbaru yang berlaku.
   - Lindungi atau hapus route publik `/api/debug-config` di [routes/api.php](file:///c:/Users/irham/Projects/absen/backend/routes/api.php) (pindahkan ke dalam `auth:sanctum` atau batasi hanya saat `app()->isLocal()`).
   - Pastikan seeder default (`DatabaseSeeder` / `AdminSeeder` / `GuruSeeder` / `MuridSeeder`) mengisi password ter-hash standar uji coba agar akun testing tetap bisa login setelah fallback dihapus.

---

## 5. Bagian yang Diserahkan ke Implementer (Builder)
- Penulisan unit/feature test PHPUnit di `backend/tests/Feature/` untuk memverifikasi:
  - `migrate:fresh` berhasil,
  - login web & API (Admin, Guru, Wali Kelas, Murid) tanpa fallback password,
  - scan QR / upload bukti / absensi manual mengisi `guru_id` & `tahun_ajaran_id` dan menolak duplikat harian,
  - `HibernationService` rollover ke tahun ajaran baru,
  - query halaman web `Murid`, `Guru`, `WaliKelas`, dan `Admin`.
- Detail pesan error validasi spesifik per form (tetap berbahasa Indonesia yang konsisten).
