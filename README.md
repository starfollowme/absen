<div align="center">
  <img src="backend/public/img/logo11.png" alt="Logo SMK Negeri 11 Bandung" width="92" />
  <h1>e-Absen Sebelas</h1>
  <p>
    <strong>Sistem Absensi Digital Terpadu SMK Negeri 11 Bandung</strong><br />
    Monorepo berisi Web Portal &amp; REST API berbasis <strong>Laravel 12</strong> serta aplikasi mobile <strong>Flutter</strong> untuk Admin, Guru, Wali Kelas, dan Murid.
  </p>

  <p>
    <img src="https://img.shields.io/badge/Laravel-12-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 12" />
    <img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.2+" />
    <img src="https://img.shields.io/badge/Flutter-3.x-02569B?style=flat-square&logo=flutter&logoColor=white" alt="Flutter 3.x" />
    <img src="https://img.shields.io/badge/Database-MySQL-4479A1?style=flat-square&logo=mysql&logoColor=white" alt="MySQL" />
    <img src="https://img.shields.io/badge/Auth-Sanctum%20%26%20Session-0F172A?style=flat-square" alt="Laravel Sanctum" />
  </p>

  <p>
    <a href="#arsitektur-sistem">Arsitektur</a> •
    <a href="#fitur-utama">Fitur Utama</a> •
    <a href="#struktur-folder">Struktur Folder</a> •
    <a href="#panduan-instalasi">Instalasi</a> •
    <a href="#akun-demo-seeder">Akun Demo</a> •
    <a href="#pengujian">Pengujian</a>
  </p>
</div>

---

## Ringkasan Proyek

**e-Absen Sebelas** dirancang untuk memusatkan pencatatan dan pemantauan kehadiran siswa secara real-time dalam satu sistem yang saling terhubung antara portal web sekolah dan aplikasi mobile Android/Flutter.

- **Satu Pusat Data**: Master kelas, guru, murid, penugasan mata pelajaran, tahun ajaran, dan histori absensi dikelola terpusat di backend Laravel + MySQL.
- **Akurat secara Zona Waktu**: Seluruh kalkulasi kehadiran menggunakan zona waktu **WIB (`Asia/Jakarta`)** dengan batas keterlambatan otomatis pada pukul **`06:30:00 WIB`**.
- **Aman terhadap Pergantian Tahun Ajaran**: Setiap catatan absensi menyimpan snapshot `kelas_id` dan `tahun_ajaran_id`, sehingga riwayat lama tetap terjaga saat kenaikan kelas maupun hibernasi tahun ajaran.

---

## Arsitektur Sistem

```mermaid
flowchart LR
    Mobile["Aplikasi Mobile Flutter\n(Murid, Guru, Wali Kelas)"] -->|"REST API /api/* + Bearer Sanctum"| Backend["Laravel 12 Backend\n(API & Web Portal)"]
    Web["Web Browser\n(Admin, Guru, Wali Kelas, Murid)"] -->|"Web Session Multi-Guard"| Backend
    Backend <-->|"Eloquent ORM"| DB[("MySQL Database\naplikasi_absensi")]
```

---

## Fitur Utama

### 1. Portal Web (`backend/`)

| Peran | Kemampuan Utama |
| :--- | :--- |
| **Admin** | Dashboard KPI & 3 grafik Chart.js (*Tren Kehadiran*, *Status Hari Ini*, *Hadir vs Tidak Hadir*), CRUD & Import/Export Excel untuk **Kelas**, **Guru**, **Murid**, **User/Role**, Penugasan Guru Mapel, Manajemen **Tahun Ajaran** (aktivasi, hibernasi, rollover kenaikan kelas, migrasi wali kelas), **Laporan Absensi + Export Excel**, serta **Excel Cleaner**. |
| **Guru** | Input absensi harian per kelas (*Tandai Semua Hadir*), melihat riwayat absensi kelas yang diampu, dan mengelola profil. |
| **Wali Kelas** | Semua fitur Guru ditambah Dashboard Kelas khusus, daftar murid kelas aktif, laporan kehadiran kelas, dan ekspor data murid/absensi ke Excel. |
| **Murid** | Melihat status kehadiran hari ini, riwayat absensi pribadi, serta memperbarui profil dan password. |

**Sorotan UI/UX Web:**
- Tema **Light & Dark Mode** persisten (`localStorage` + deteksi `prefers-color-scheme`) dengan pembaruan palet grafik Chart.js secara langsung.
- Indikator progres navigasi atas (`#eaTopLoader`), tombol submit anti double-submit dengan status loading, dialog konfirmasi SweetAlert2, serta bottom navigation bar untuk tampilan mobile web.

### 2. Aplikasi Mobile (`mobile/`)

- **Antarmuka & Koneksi**: `SplashScreen` dengan animasi Hero + shimmer beam, pemilih peran, penyimpanan token aman menggunakan `flutter_secure_storage`, dan halaman **Pengaturan Server** dinamis (mendukung `10.0.2.2:8000` untuk emulator, IP LAN `192.168.x.x:8000` untuk perangkat fisik, maupun domain HTTPS).
- **Portal Murid**: Scan QR Code absensi (`mobile_scanner`), unggah foto bukti izin/sakit (`image_picker`), riwayat absensi lengkap, profil, ubah password, dan penunjuk jam WIB langsung.
- **Portal Guru & Wali Kelas**: Dashboard harian dan statistik bulanan, absensi kelas manual, dukungan QR Code kelas (`qr_flutter`), serta pemantauan dokumen bukti siswa.

---

## Tech Stack

| Lapisan | Teknologi |
| :--- | :--- |
| **Backend & API** | PHP `^8.2`, Laravel `^12.0`, Laravel Sanctum `^4.2`, Spatie Laravel Permission `^6.21` |
| **Dokumen & Spreadsheet** | Maatwebsite Excel `^3.1`, PhpSpreadsheet `^1.30`, Carbon `^3.10` |
| **Frontend Web** | Blade Templates, Bootstrap `5.3.3`, Chart.js `4.4.1`, SweetAlert2 `11`, FontAwesome `6.5.1` |
| **Mobile App** | Flutter (Dart `>=3.0.0 <4.0.0`), `mobile_scanner`, `qr_flutter`, `flutter_secure_storage`, `image_picker`, `cached_network_image`, `http`, `connectivity_plus`, `shared_preferences`, `intl` |
| **Database & Pengujian** | MySQL, PHPUnit `^11.5.3`, `flutter_test` |

---

## Struktur Folder

```text
absen/
├── backend/                     # Aplikasi Web & REST API Laravel 12
│   ├── app/
│   │   ├── Console/Commands/    # Command Artisan kustom
│   │   ├── Http/Controllers/    # Admin, Guru, WaliKelas, Murid & API Controllers
│   │   ├── Models/              # Admin, Guru, Murid, Kelas, Absensi, TahunAjaran, dll.
│   │   └── Services/            # HibernationService (rollover tahun ajaran)
│   ├── database/
│   │   ├── migrations/          # Skema tabel & integritas referensial
│   │   └── seeders/             # Seeder master data & akun demo
│   ├── public/css/              # Design system e-Absen (light & dark tokens)
│   ├── resources/views/         # Blade layouts & portal per peran
│   ├── routes/                  # Definisi web.php & api.php
│   └── tests/                   # Unit & Feature tests PHPUnit
│
├── mobile/                      # Aplikasi Mobile Flutter
│   ├── lib/
│   │   ├── config/              # ApiConfig (normalisasi URL server & timeout)
│   │   ├── screens/             # Auth, Guru, Murid, Scanner QR, Wali Kelas
│   │   ├── services/            # ApiService & SecureTokenStore
│   │   ├── theme/               # AppTheme (Light & Dark Material 3)
│   │   ├── utils/               # Format waktu WIB, validasi, error handler
│   │   └── widgets/             # Komponen UI pakai ulang
│   ├── docs/                    # Dokumentasi tambahan & troubleshooting mobile
│   └── test/                    # Unit & Widget tests Flutter
│
└── README.md
```

---

## Panduan Instalasi

### Prasyarat

- **PHP `>= 8.2`** & **Composer**
- **MySQL** (misalnya via Laragon / XAMPP / service MySQL lokal)
- **Flutter SDK** (Dart `>= 3.0.0 < 4.0.0`) untuk menjalankan atau mem-build aplikasi mobile

### 1. Setup Backend (`backend/`)

```bash
git clone https://github.com/starfollowme/absen.git
cd absen/backend

composer install
cp .env.example .env
php artisan key:generate
```

Sesuaikan kredensial MySQL pada file `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=aplikasi_absensi
DB_USERNAME=root
DB_PASSWORD=
```

Pastikan database `aplikasi_absensi` sudah dibuat, lalu jalankan migrasi, seeder, dan server lokal:

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=0.0.0.0 --port=8000
```

> [!TIP]
> Gunakan flag `--host=0.0.0.0` agar perangkat Android fisik dalam satu jaringan Wi-Fi/hotspot dapat mengakses backend. Buka `http://localhost:8000` di browser untuk mengakses portal web.

### 2. Setup Aplikasi Mobile (`mobile/`)

```bash
cd ../mobile
flutter pub get
flutter run
```

**Konfigurasi URL Server di Aplikasi Mobile:**
- **Emulator Android**: URL bawaan mengarah ke `http://10.0.2.2:8000/api`.
- **Perangkat Fisik (HP)**: Buka menu **Pengaturan Server** (ikon roda gigi di layar pilih peran/login), lalu masukkan alamat IP LAN komputer backend (contoh: `192.168.1.10:8000`) atau domain HTTPS aktif tanpa perlu compile ulang.

---

## Akun Demo Seeder

Menjalankan `php artisan db:seed` (`DatabaseSeeder`) akan membuat akun contoh berikut untuk pengujian lokal:

| Peran | NIP / NIS | Password | Keterangan |
| :--- | :--- | :--- | :--- |
| **Super Admin** | `00000000000000000` | `admin123` | `AdminSeeder` (`admin@sekolah.ac.id`) |
| **Guru & Wali Kelas** | `198501012010011001` | `guru123` | `GuruSeeder` — Budi Santoso, S.Pd (Wali Kelas `12 RPL 1`) |
| **Guru Mapel** | `198503032010011003` | `guru123` | `GuruSeeder` — Ahmad Wijaya, S.Pd |
| **Murid** | `2024001001` | `murid123` | `MuridAuthSeeder` — Ahmad Rizky |

> [!WARNING]
> Segera ubah password akun bawaan dan nonaktifkan data demo sebelum men-deploy aplikasi ke server produksi.

---

## Ringkasan Endpoint API

| Kategori | Endpoint Utama | Autentikasi |
| :--- | :--- | :--- |
| **Health & Auth** | `GET /api/ping`, `POST /api/auth/login`, `POST /api/murid/login`, `POST /api/walikelas/login` | Publik |
| **Profil & Password** | `GET /api/auth/user`, `POST /api/auth/logout`, `POST /api/account/change-password` | `auth:sanctum` |
| **Murid** | `GET /api/murid/today-status`, `GET /api/murid/riwayat`, `POST /api/murid/absensi/scan`, `POST /api/murid/absensi/upload-bukti` | `auth:sanctum` |
| **Guru Mapel** | `GET /api/guru/kelas-saya`, `GET/POST /api/guru/mapel/assignments` | `auth:sanctum` |
| **Wali Kelas** | `GET /api/walikelas/students`, `GET /api/walikelas/attendance/daily`, `GET /api/walikelas/attendance/history`, `GET /api/walikelas/stats/monthly` | `auth:sanctum` |
| **Absensi & Kelas** | `GET /api/kelas`, `POST /api/absensi/manual`, `PUT /api/absensi/{id}`, `GET /api/absensi/kelas/{id_kelas}` | `auth:sanctum` |

---

## Pengujian

### Backend Laravel

Sesuai [phpunit.xml](backend/phpunit.xml), pengujian Laravel menggunakan database MySQL `aplikasi_absensi_test`. Pastikan database tersebut tersedia terlebih dahulu, lalu jalankan:

```bash
cd backend
php artisan test
```

### Mobile Flutter

```bash
cd mobile
flutter test
```

---

## Dokumentasi Terkait

- [Panduan Mobile Flutter](mobile/docs/README_FLUTTER.md)
- [Panduan QR Scanner](mobile/docs/QR_SCANNER_GUIDE.md)
- [Troubleshooting Mobile & Koneksi Server](mobile/docs/TROUBLESHOOTING.md)
- [Catatan Perbaikan Mobile](mobile/docs/README_FIXED.md)
