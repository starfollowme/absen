# Laravel Database, Logic & Security Fix Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Memperbaiki skema database, migrasi, logic bisnis (termasuk promosi naik kelas 10→11→12→lulus saat ganti tahun ajaran), manajemen user/kelas/absensi web & API, dan celah keamanan login pada backend Laravel sambil menjaga kompatibilitas penuh dengan aplikasi mobile Flutter.

**Architecture:** Menyatukan seluruh model, controller, dan seeder ke arsitektur 3 tabel autentikasi (`admins`, `gurus`, `murid`) beserta `WaliKelasAssignment` dan `GuruMapelAssignment`, memperbaiki migrasi agar `migrate:fresh` mulus serta menambah constraint integritas data, dan membungkus alur kritis dengan feature tests PHPUnit pada database MySQL terisolasi (`aplikasi_absensi_test`).

**Tech Stack:** PHP 8.3, Laravel 12, MySQL (`pdo_mysql`), Laravel Sanctum, PHPUnit 11.

**Spec:** `docs/superpowers/specs/2026-11-27-laravel-db-logic-fix-design.md`

---

## Global Constraints

- Kontrak URL endpoint dan struktur JSON response yang dikonsumsi `mobile/` tidak boleh dipecah.
- `mobile/` tidak diubah pada rencana ini.
- Seluruh fallback password plaintext (`murid123`, `guru123`, NIS sebagai password saat login) wajib dihapus; autentikasi hanya melalui `Hash::check()`.
- Penambahan murid baru (`Admin\MuridController::store()`) dan import Excel (`MuridController` / `GuruController`) tetap mengizinkan password awal otomatis yang langsung di-hash (`nis` untuk murid, `password123` bila kosong pada import guru).
- Otorisasi `Api\AbsensiController::absensiManual()` dan `update()` menolak `Murid` (`403`) dan membatasi `Guru` hanya pada kelas yang diampu aktif di tahun ajaran berjalan (`Admin` bebas akses).
- `HibernationService` menonaktifkan `GuruMapelAssignment` tahun lama saat hibernasi dan tidak menyalinnya otomatis; `migrateStudents()` mempromosikan siswa aktif tingkat `10→11`, `11→12` (pencocokan `tingkat + jurusan + nomor rombel`) dan meluluskan tingkat `12` (`status = 'lulus'`, `is_hibernated = true`).
- `Admin\UserController` mengelola model `Admin` (`admins` + `admin_role`) dengan `email` wajib dan role khusus panel Admin.

## Review Focus

1. **Timezone boundary pada `statusFromCheckInTime()`:** `Carbon` UTC vs `Asia/Jakarta` saat `06:29:59` vs `06:30:01` WIB pada tanggal yang berbeda dengan tanggal server -> dipatok dengan unit test di Task 2.
2. **Duplikat absensi harian / race condition:** `scan()` atau insert ganda pada `(murid_id, tanggal)` harus ditolak bersih (`409`) atau ditangani oleh `updateOrCreate()` tanpa 500 error -> dipatok dengan database constraint & feature test di Task 1 & Task 4.
3. **Siswa `lulus` mencoba login atau di-scan QR:** harus ditolak saat login web/API maupun `scan()` meskipun masih punya record di tabel `murid` -> dipatok dengan feature test di Task 3 & Task 5.
4. **Promosi lintas nama rombel kurikulum (`10 PPLG 1` → `11 RPL 1`) & data guru/kelas tahun lama:** `migrateStudents()` dan `migrateTeachers()` harus cocokkan `jurusan` + nomor rombel (bukan `nama_kelas` mentah atau `kelas_id` lama) -> dipatok dengan feature test di Task 5.
5. **Validasi `Admin\UserController` & `Murid\ProfileController` terhadap kolom DB asli:** memastikan tidak ada `Unknown column 'email'` di `users` maupun `murid` -> dipatok dengan feature test di Task 6.

---

### Task 1: Test Harness & Perbaikan Skema/Migrasi Database

**Files:**
- Create: `backend/phpunit.xml`
- Modify: `backend/database/migrations/2025_09_04_114751_remove_tanggal_lahir_from_murid_table.php`
- Modify: `backend/database/migrations/2025_09_05_200000_fix_database_relationships.php`
- Modify: `backend/database/migrations/2025_09_07_000003_add_authentication_to_murid_table.php`
- Create: `backend/database/migrations/2026_11_27_000001_add_constraints_and_murid_status.php`
- Test: `backend/tests/Feature/DatabaseSchemaTest.php`

**Interfaces:**
- Produces:
  - Tabel `absensi` dengan kolom `guru_id` (nullable), `tahun_ajaran_id`, dan unique index `absensi_murid_tanggal_unique (murid_id, tanggal)`.
  - Tabel `kelas` dengan composite unique `kelas_nama_tahun_unique (nama_kelas, tahun_ajaran_id)`.
  - Tabel `murid` dengan kolom `password` (nullable di skema), `status` (`enum('aktif', 'lulus', 'nonaktif') default 'aktif'`).
  - `backend/phpunit.xml` mengarah ke database MySQL `aplikasi_absensi_test`.

- [ ] **Step 1: Buat `backend/phpunit.xml` dan siapkan database test `aplikasi_absensi_test`**

Buat `backend/phpunit.xml` standar Laravel 12 dengan `DB_CONNECTION=mysql` dan `DB_DATABASE=aplikasi_absensi_test` (`APP_ENV=testing`, `BCRYPT_ROUNDS=4`), lalu buat database `aplikasi_absensi_test` di MySQL lokal.

- [ ] **Step 2: Tulis test skema yang gagal (`DatabaseSchemaTest`)**

```php
// backend/tests/Feature/DatabaseSchemaTest.php
public function test_migrate_fresh_succeeds_with_expected_constraints_and_columns(): void
{
    $this->assertTrue(Schema::hasColumn('absensi', 'guru_id'));
    $this->assertTrue(Schema::hasColumn('absensi', 'tahun_ajaran_id'));
    $this->assertFalse(Schema::hasColumn('absensi', 'user_id'));
    $this->assertTrue(Schema::hasColumn('murid', 'status'));
    $this->assertTrue(Schema::hasIndex('absensi', ['murid_id', 'tanggal'], 'unique'));
    $this->assertTrue(Schema::hasIndex('kelas', ['nama_kelas', 'tahun_ajaran_id'], 'unique'));
}
```

- [ ] **Step 3: Jalankan test untuk memverifikasi kegagalan awal**

Run (di `backend/`): `php artisan test tests/Feature/DatabaseSchemaTest.php`
Expected: FAIL karena `getDoctrineSchemaManager()` / migrasi bermasalah atau `murid.status` & unique constraints belum ada.

- [ ] **Step 4: Perbaiki 3 migrasi lama dan buat migrasi baru**
  - `2025_09_04_114751_remove_tanggal_lahir_from_murid_table.php`: cek `Schema::hasColumn('murid', 'tanggal_lahir')` sebelum `dropColumn`.
  - `2025_09_05_200000_fix_database_relationships.php`: hapus pemakaian `getDoctrineSchemaManager()`, gunakan query `information_schema.statistics` murni, dan lewati penambahan index `absensi_user_date_index` jika kolom `user_id` sudah tidak ada (`Schema::hasColumn('absensi', 'user_id')`).
  - `2025_09_07_000003_add_authentication_to_murid_table.php`: buat kolom `password` nullable (`$table->string('password')->nullable()->after('nama')`) dengan guard `Schema::hasColumn`.
  - Buat `2026_11_27_000001_add_constraints_and_murid_status.php`:
    - Pastikan `kelas` tidak lagi punya unique global `nama_kelas` (drop jika ada) dan tambah `unique(['nama_kelas', 'tahun_ajaran_id'], 'kelas_nama_tahun_unique')`.
    - Tambah `unique(['murid_id', 'tanggal'], 'absensi_murid_tanggal_unique')` pada `absensi`.
    - Tambah `$table->enum('status', ['aktif', 'lulus', 'nonaktif'])->default('aktif')->after('is_hibernated')` pada `murid`.

- [ ] **Step 5: Jalankan test dan pastikan lulus**

Run (di `backend/`): `php artisan test tests/Feature/DatabaseSchemaTest.php`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add backend/phpunit.xml backend/database/migrations backend/tests/Feature/DatabaseSchemaTest.php
git commit -m "fix(db): repair migrations and add integrity constraints and murid status"
```

---

### Task 2: Model `Absensi` & Helper Waktu Kedatangan

**Files:**
- Modify: `backend/app/Models/Absensi.php`
- Modify: `backend/app/Models/Murid.php`
- Test: `backend/tests/Unit/AbsensiModelTest.php`

**Interfaces:**
- Consumes: skema `absensi.guru_id`, `absensi.tahun_ajaran_id`, `murid.status` dari Task 1.
- Produces:
  - `Absensi::$fillable` berisi `'guru_id'` (bukan `'user_id'`).
  - `Absensi::guru(): BelongsTo` -> `Guru::class`.
  - `Absensi::statusFromCheckInTime(Carbon $time): string` membandingkan waktu di `Asia/Jakarta` pada tanggal yang sama (`<= 06:30:00` → `'Hadir'`, `> 06:30:00` → `'Terlambat'`).
  - `Murid::$fillable` mencakup `'status'` dan `Murid::scopeActive(Builder $query): Builder` memfilter `status = 'aktif'` & `is_hibernated = false`.

- [ ] **Step 1: Tulis unit test yang gagal (`AbsensiModelTest`)**

```php
// backend/tests/Unit/AbsensiModelTest.php
public function test_status_from_check_in_time_uses_time_of_day_in_wib_across_dates_and_utc(): void
{
    $earlyWibOnOldDate = Carbon::create(2025, 1, 10, 6, 30, 0, 'Asia/Jakarta');
    $lateWibOnOldDate  = Carbon::create(2025, 1, 10, 6, 30, 1, 'Asia/Jakarta');
    $earlyUtc          = Carbon::create(2026, 5, 1, 23, 15, 0, 'UTC'); // 06:15 WIB

    $this->assertSame('Hadir', Absensi::statusFromCheckInTime($earlyWibOnOldDate));
    $this->assertSame('Terlambat', Absensi::statusFromCheckInTime($lateWibOnOldDate));
    $this->assertSame('Hadir', Absensi::statusFromCheckInTime($earlyUtc));
}

public function test_absensi_fillable_uses_guru_id_not_user_id(): void
{
    $fillable = (new Absensi())->getFillable();
    $this->assertContains('guru_id', $fillable);
    $this->assertNotContains('user_id', $fillable);
}
```

- [ ] **Step 2: Jalankan unit test untuk verifikasi gagal**

Run (di `backend/`): `php artisan test tests/Unit/AbsensiModelTest.php`
Expected: FAIL (`statusFromCheckInTime` salah bandingkan tanggal & `$fillable` masih `user_id`).

- [ ] **Step 3: Perbarui `Absensi.php` dan `Murid.php`**
  - Di `Absensi.php`: ganti `'user_id'` → `'guru_id'` di `$fillable`; tambah `guru(): BelongsTo`; perbaiki `statusFromCheckInTime(Carbon $time)` membandingkan `$wib = $time->copy()->timezone('Asia/Jakarta')` terhadap `$wib->copy()->setTime(6, 30, 0)`; perbaiki relasi `waliKelas()` atau arahkan ke `guru()`/`murid->kelas`.
  - Di `Murid.php`: tambahkan `'status'` ke `$fillable` dan `scopeActive(Builder $query): Builder`.

- [ ] **Step 4: Jalankan unit test untuk verifikasi lulus**

Run (di `backend/`): `php artisan test tests/Unit/AbsensiModelTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add backend/app/Models/Absensi.php backend/app/Models/Murid.php backend/tests/Unit/AbsensiModelTest.php
git commit -m "fix(model): align Absensi fillable/timezone check and add Murid active scope"
```

---

### Task 3: Penutupan Celah Auth, Pemblokiran Siswa Lulus & `Api\AuthController::me()`

**Files:**
- Modify: `backend/app/Http/Controllers/Api/MuridAuthController.php`
- Modify: `backend/app/Http/Controllers/Api/WalikelasAuthController.php`
- Modify: `backend/app/Http/Controllers/Api/AuthController.php`
- Modify: `backend/app/Http/Controllers/Auth/UniversalLoginController.php`
- Test: `backend/tests/Feature/AuthSecurityTest.php`

**Interfaces:**
- Consumes: `Murid.status` dari Task 1 & 2.
- Produces:
  - Login API & Web menolak password hardcoded (`murid123`, `guru123`, NIS) bila hash tidak cocok.
  - Login API & Web menolak `Murid` dengan `status !== 'aktif'` (`403` di API, error validasi di Web).
  - `GET /api/auth/me` (`AuthController@me` atau `AuthMeController`) tidak crash untuk `Admin`, `Guru`, maupun `Murid`.

- [ ] **Step 1: Tulis feature test yang gagal (`AuthSecurityTest`)**

Test mencakup:
1. Murid dengan password custom tidak bisa login memakai `'murid123'` maupun NIS-nya di `POST /api/murid/login`.
2. Guru dengan password custom tidak bisa login memakai `'guru123'` di `POST /api/walikelas/login`.
3. Murid berstatus `'lulus'` ditolak saat login via `POST /api/murid/login`, `POST /api/auth/login`, dan `POST /login`.
4. `AuthController::me()` mengembalikan JSON sukses untuk token `Guru` dan `Murid` tanpa error `RelationNotFoundException`.

- [ ] **Step 2: Jalankan test untuk verifikasi gagal**

Run (di `backend/`): `php artisan test tests/Feature/AuthSecurityTest.php`
Expected: FAIL (fallback password masih diterima & siswa lulus masih lolos).

- [ ] **Step 3: Implementasikan perbaikan pada 4 controller auth**
  - Hapus fallback `$request->password === $nisValue`, `'murid123'`, `'guru123'` di `MuridAuthController` dan `WalikelasAuthController`.
  - Cek `$murid->status !== 'aktif'` (atau `is_hibernated`) di `MuridAuthController::login`, `Api\AuthController::login`, dan `UniversalLoginController::login` — tolak dengan pesan jelas.
  - Perbaiki `Api\AuthController::me()` agar mendeteksi `Admin`, `Guru`, dan `Murid` tanpa memanggil `$user->load('roles')` pada `Guru`/`Murid`.

- [ ] **Step 4: Jalankan test untuk verifikasi lulus**

Run (di `backend/`): `php artisan test tests/Feature/AuthSecurityTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add backend/app/Http/Controllers/Api/MuridAuthController.php backend/app/Http/Controllers/Api/WalikelasAuthController.php backend/app/Http/Controllers/Api/AuthController.php backend/app/Http/Controllers/Auth/UniversalLoginController.php backend/tests/Feature/AuthSecurityTest.php
git commit -m "fix(security): remove plaintext password bypasses and block graduated student logins"
```

---

### Task 4: Otorisasi & Integritas Data pada `Api\AbsensiController` dan `/api/debug-config`

**Files:**
- Modify: `backend/app/Http/Controllers/Api/AbsensiController.php`
- Modify: `backend/routes/api.php`
- Test: `backend/tests/Feature/ApiAttendanceAuthorizationTest.php`

**Interfaces:**
- Consumes: `Absensi.guru_id`, `Absensi.tahun_ajaran_id`, `Murid.status`, `WaliKelasAssignment`, `GuruMapelAssignment`.
- Produces:
  - Helper `canManageStudentAttendance($user, Murid $murid): bool` di `Api\AbsensiController`.
  - `absensiManual()`, `uploadBukti()`, dan `scan()` selalu mengisi `tahun_ajaran_id` aktif dan `guru_id` (bila dilakukan `Guru`).
  - Endpoint `/api/debug-config` dipindahkan ke dalam middleware `auth:sanctum` (atau hanya aktif di `app()->isLocal()`).

- [ ] **Step 1: Tulis feature test yang gagal (`ApiAttendanceAuthorizationTest`)**

Test mencakup:
1. Token `Murid` yang memanggil `POST /api/absensi/manual` atau `PUT /api/absensi/update/{id}` mendapat `403`.
2. Token `Guru` yang **tidak** mengampu kelas siswa terkait mendapat `403` di `absensiManual` dan `update`.
3. Token `Guru` pengampu kelas berhasil menyimpan `absensiManual` dan record di DB memiliki `guru_id` + `tahun_ajaran_id` aktif.
4. `POST /api/murid/absensi/upload-bukti` oleh `Murid` mengisi `tahun_ajaran_id` aktif & `guru_id = null`.
5. `POST /api/murid/absensi/scan` menolak siswa berstatus `'lulus'` (`403` / `422`) dan mengembalikan `409` bila di-scan dua kali di hari yang sama.
6. `GET /api/debug-config` tanpa token mengembalikan `401`.

- [ ] **Step 2: Jalankan test untuk verifikasi gagal**

Run (di `backend/`): `php artisan test tests/Feature/ApiAttendanceAuthorizationTest.php`
Expected: FAIL.

- [ ] **Step 3: Implementasikan otorisasi & pengisian `guru_id` / `tahun_ajaran_id` di `Api\AbsensiController` dan `routes/api.php`**
  - Buat helper private `canManageStudentAttendance($user, Murid $murid): bool` (`Admin` = true; `Guru` = cek `WaliKelasAssignment` atau `GuruMapelAssignment` aktif pada `tahun_ajaran_id` aktif untuk `$murid->kelas_id`; selain itu = false).
  - Terapkan helper pada `absensiManual()` dan `update()`, return `403` jika false.
  - Perbaiki `absensiManual()` dan `uploadBukti()` agar mengisi `guru_id` & `tahun_ajaran_id` (dan `waktu_absen` timezone `Asia/Jakarta`).
  - Tolak `scan()` bila `$murid->status !== 'aktif'`.
  - Pindahkan `/debug-config` di `routes/api.php` ke dalam grup `auth:sanctum`.

- [ ] **Step 4: Jalankan test untuk verifikasi lulus**

Run (di `backend/`): `php artisan test tests/Feature/ApiAttendanceAuthorizationTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add backend/app/Http/Controllers/Api/AbsensiController.php backend/routes/api.php backend/tests/Feature/ApiAttendanceAuthorizationTest.php
git commit -m "fix(api): enforce class authorization and store guru_id and tahun_ajaran_id on attendance"
```

---

### Task 5: Siklus Tahun Ajaran, Naik Kelas (`10→11→12`) & Kelulusan (`12→Lulus`) di `HibernationService`

**Files:**
- Modify: `backend/app/Services/HibernationService.php`
- Test: `backend/tests/Feature/AcademicYearRolloverTest.php`

**Interfaces:**
- Consumes: composite unique `kelas(nama_kelas, tahun_ajaran_id)` dan `murid.status` dari Task 1 & 2.
- Produces:
  - `HibernationService::hibernateAcademicYear($tahunAjaranId)` juga menonaktifkan `GuruMapelAssignment` tahun terkait (`is_active = false`).
  - `HibernationService::migrateClasses($previousYearId, $currentYearId)` menyalin rombel tingkat `10`, `11`, `12` ke tahun baru.
  - `HibernationService::migrateTeachers($previousYearId, $currentYearId, array $options = [])` mengelompokkan berdasarkan `guru_id` dan memetakan `kelas_id` lama ke kelas tahun baru berdasarkan `tingkat + jurusan + nama_kelas` (tanpa menyalin `GuruMapelAssignment`).
  - `HibernationService::migrateStudents($previousYearId, $currentYearId)` mempromosikan siswa aktif tingkat `10→11` dan `11→12` (mencocokkan `tingkat = oldTingkat + 1`, `jurusan`, dan nomor rombel sehingga `10 PPLG 1` cocok ke `11 RPL 1`) dengan meng-update record siswa (`kelas_id`, `tahun_ajaran_id`, `is_hibernated = false`, `status = 'aktif'`), serta meluluskan siswa tingkat `12` (`status = 'lulus'`, `is_hibernated = true`), sambil menjaga record `absensi` tahun lama tetap utuh.

- [ ] **Step 1: Tulis feature test yang gagal (`AcademicYearRolloverTest`)**

Test mencakup skenario lengkap pergantian tahun ajaran:
1. Tahun 1 memiliki kelas `10 PPLG 1` (jurusan `RPL`, tingkat `10`), `11 RPL 1` (jurusan `RPL`, tingkat `11`), `12 RPL 1` (jurusan `RPL`, tingkat `12`), `10 TJKT` (jurusan `TKJ`, tingkat `10`), `11 TKJ` (jurusan `TKJ`, tingkat `11`).
2. Masing-masing kelas memiliki siswa aktif (dengan password custom & histori `absensi` tahun 1), plus `WaliKelasAssignment` dan `GuruMapelAssignment` aktif.
3. Jalankan `reactivateForNewAcademicYear($tahun2->id, ['migrate_classes' => true, 'migrate_students' => true])`:
   - Siswa `10 PPLG 1` berpindah ke `11 RPL 1` tahun 2 (`status = 'aktif'`, password tetap terjaga).
   - Siswa `10 TJKT` berpindah ke `11 TKJ` tahun 2.
   - Siswa `11 RPL 1` berpindah ke `12 RPL 1` tahun 2.
   - Siswa `12 RPL 1` menjadi `status = 'lulus'`, `is_hibernated = true`, dan tidak masuk rombel tahun 2.
   - Data `absensi` tahun 1 masih terikat ke `$tahun1->id` dan tidak hilang.
   - `WaliKelasAssignment` tahun 2 menunjuk ke `kelas_id` baru di `$tahun2->id` (bukan ID kelas tahun 1).
   - `GuruMapelAssignment` tahun 1 menjadi `is_active = false`, dan tidak ada `GuruMapelAssignment` otomatis dibuat di tahun 2.

- [ ] **Step 2: Jalankan test untuk verifikasi gagal**

Run (di `backend/`): `php artisan test tests/Feature/AcademicYearRolloverTest.php`
Expected: FAIL.

- [ ] **Step 3: Implementasikan perbaikan di `HibernationService.php`**
  - Tambah helper `extractRombelNumber(string $namaKelas): ?string` dan `findTargetClassForPromotion(Kelas $oldKelas, int $targetYearId, int $targetTingkat): ?Kelas`.
  - Perbaiki `hibernateAcademicYear()`, `migrateTeachers()`, `migrateClasses()`, dan `migrateStudents()` sesuai kontrak di atas.

- [ ] **Step 4: Jalankan test untuk verifikasi lulus**

Run (di `backend/`): `php artisan test tests/Feature/AcademicYearRolloverTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add backend/app/Services/HibernationService.php backend/tests/Feature/AcademicYearRolloverTest.php
git commit -m "feat(rollover): promote grade 10->11->12, graduate grade 12, and fix teacher migration"
```

---

### Task 6: Perbaikan Web Controllers, Blade Terkait, Routes & Seeders

**Files:**
- Modify: `backend/app/Http/Controllers/Admin/DashboardController.php`
- Modify: `backend/app/Http/Controllers/Admin/UserController.php`
- Modify: `backend/app/Http/Controllers/Admin/KelasController.php`
- Modify: `backend/app/Http/Controllers/Guru/AbsenController.php`
- Modify: `backend/app/Http/Controllers/Walikelas/KelasManagementController.php`
- Modify: `backend/app/Http/Controllers/Murid/AttendanceController.php`
- Modify: `backend/app/Http/Controllers/Murid/ProfileController.php`
- Modify: `backend/routes/web.php`
- Modify: `backend/resources/views/admin/users/index.blade.php`
- Modify: `backend/resources/views/admin/users/create.blade.php`
- Modify: `backend/resources/views/admin/users/edit.blade.php`
- Modify: `backend/resources/views/guru/absen/index.blade.php`
- Modify: `backend/resources/views/murid/profile/index.blade.php`
- Modify: `backend/database/seeders/AbsensiSeeder.php`
- Test: `backend/tests/Feature/WebControllersFixTest.php`

**Interfaces:**
- Consumes: `Admin`, `Guru`, `Murid`, `Absensi.guru_id`, `WaliKelasAssignment`, `GuruMapelAssignment`.
- Produces:
  - `Admin\DashboardController` menghitung `$totalGuru` dari `Guru`, `$kelasStats` dari `activeWaliKelasAssignment` pada tahun aktif.
  - `Admin\UserController` CRUD pada model `Admin` + `admin_role` dengan `email` wajib dan role panel Admin.
  - `Admin\KelasController` validasi `nama_kelas` unique per `tahun_ajaran_id` dan eager load `waliKelasAssignments.guru`.
  - `Guru\AbsenController` mendukung kelas yang diampu guru (`?kelas_id=`), menyimpan `guru_id` & `tahun_ajaran_id`, dan memvalidasi otorisasi kelas pada `store()`.
  - `Walikelas\KelasManagementController::getWaliKelasClass()` membaca `WaliKelasAssignment` aktif tahun ajaran berjalan.
  - `Murid\AttendanceController` query `murid_id` & `tanggal`; `Murid\ProfileController` update `nama`, `no_telp`, `alamat`, `password` di `Murid`.
  - `AbsensiSeeder` memakai `Guru` dan kolom `guru_id`.

- [ ] **Step 1: Tulis feature test yang gagal (`WebControllersFixTest`)**

Test mencakup:
1. Admin membuat, mengedit, dan melihat list di `admin.users.*` (tersimpan ke tabel `admins` dengan `email` wajib).
2. Admin dashboard menampilkan `$totalGuru` dari `gurus` dan `dengan_wali`/`tanpa_wali` sesuai `WaliKelasAssignment` tahun aktif.
3. Guru yang mengampu kelas (bukan `XII RPL 1`) membuka `GET /guru/attendance` dan menyimpan `POST /guru/attendance` — tersimpan dengan `guru_id` & `tahun_ajaran_id`, sedangkan submit ke kelas yang bukan ampuannya ditolak `403`.
4. Wali kelas dengan `WaliKelasAssignment` aktif (tanpa kolom legacy `kelas.wali_kelas_id`) dapat membuka `GET /walikelas/kelas/dashboard`.
5. Murid membuka `GET /murid/attendance-history` (melihat absensinya sendiri via `murid_id`) dan mengupdate profil (`PUT /murid/profile`) dengan `name`, `no_telp`, `alamat` yang tersimpan ke `murid.nama`.

- [ ] **Step 2: Jalankan test untuk verifikasi gagal**

Run (di `backend/`): `php artisan test tests/Feature/WebControllersFixTest.php`
Expected: FAIL.

- [ ] **Step 3: Implementasikan perbaikan pada seluruh controller, views terkait, `routes/web.php`, dan `AbsensiSeeder.php`**
  - Perbarui `Admin\DashboardController`, `Admin\UserController`, `Admin\KelasController`, `Guru\AbsenController`, `Walikelas\KelasManagementController`, `Murid\AttendanceController`, `Murid\ProfileController`, `routes/web.php` (`admin.assignments.*` middleware `['web', 'admin.auth']`).
  - Perbarui view `admin/users/{index,create,edit}.blade.php` (wajibkan email & hapus kolom relasi `kelas`/`waliKelas` yang bukan milik `Admin`), `guru/absen/index.blade.php` (tambahkan selector kelas jika `$kelasList->count() > 1` + kirim hidden `kelas_id`), dan `murid/profile/index.blade.php` (hapus field `email` yang tidak ada di tabel `murid`).
  - Perbaiki `AbsensiSeeder.php` agar mengambil guru dari `Guru` dan insert ke `'guru_id'`.

- [ ] **Step 4: Jalankan test untuk verifikasi lulus**

Run (di `backend/`): `php artisan test tests/Feature/WebControllersFixTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add backend/app/Http/Controllers backend/routes/web.php backend/resources/views/admin/users backend/resources/views/guru/absen/index.blade.php backend/resources/views/murid/profile/index.blade.php backend/database/seeders/AbsensiSeeder.php backend/tests/Feature/WebControllersFixTest.php
git commit -m "fix(web): align admin, guru, walikelas, and murid controllers with new schema"
```

---

### Task 7: Verifikasi Menyeluruh Migrasi, Seeder & Full Test Suite

**Files:**
- Modify (if needed): any test or seeder failing integration

- [ ] **Step 1: Uji `migrate:fresh` dan seeder pada database test `aplikasi_absensi_test`**

Run (di `backend/`):
`php artisan migrate:fresh --env=testing --seed` (atau pastikan seluruh seeder inti `AdminSeeder`, `GuruSeeder`, `TahunAjaranSeeder`, `KelasSeeder`, `MuridAuthSeeder`, `RoleSeeder`, `AdminRoleSeeder`, `AbsensiSeeder` berjalan tanpa error pada DB testing).
Expected: exit code `0`.

- [ ] **Step 2: Jalankan seluruh test suite PHPUnit**

Run (di `backend/`): `php artisan test`
Expected: Semua test PASS tanpa ada yang di-skip.

- [ ] **Step 3: Verifikasi status git & tidak menyentuh `main`**

Run: `git status -sb; git log -n 8 --oneline`
Expected: Branch `feat/monorepo-mobile`, working tree clean.
