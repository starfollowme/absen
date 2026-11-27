# Flutter Absensi App - Panduan Konfigurasi

## 📱 Deskripsi
Aplikasi Flutter untuk sistem absensi guru yang terintegrasi dengan backend Laravel.

## 🚀 Cara Menjalankan Aplikasi

### 1. Prasyarat
- Flutter SDK terinstall
- Android Studio / VS Code
- Laravel backend berjalan di port 8000
- Emulator Android atau perangkat fisik

### 2. Konfigurasi API URL

**PENTING**: Sesuaikan URL API di file `lib/config/api_config.dart`:

```dart
// Untuk Emulator Android
static const String emulatorUrl = 'http://10.0.2.2:8000/api';

// Untuk Perangkat Fisik (HP) - Ganti dengan IP komputer Anda
static const String deviceUrl = 'http://192.168.1.100:8000/api';

// Untuk localhost (desktop)
static const String localhostUrl = 'http://localhost:8000/api';

// URL yang sedang digunakan (ubah sesuai kebutuhan)
static const String baseUrl = emulatorUrl;
```

### 3. Cara Mengetahui IP Komputer

#### Windows:
```bash
ipconfig
```
Cari "IPv4 Address" di bagian adapter yang terhubung ke WiFi/LAN.

#### macOS/Linux:
```bash
ifconfig
# atau
ip addr show
```

### 4. Menjalankan Aplikasi

```bash
# Masuk ke direktori Flutter
cd flutter_absensi

# Install dependencies
flutter pub get

# Jalankan aplikasi
flutter run
```

## 🔧 Troubleshooting

### Masalah Koneksi API

1. **Error "Tidak ada koneksi internet"**
   - Pastikan perangkat terhubung ke internet
   - Cek apakah Laravel backend berjalan di port 8000

2. **Error "Request timeout"**
   - Cek URL API di `api_config.dart`
   - Pastikan IP address benar
   - Cek firewall settings

3. **Error "Connection refused"**
   - Pastikan Laravel backend berjalan
   - Cek apakah port 8000 tidak diblokir
   - Coba restart Laravel server

### Masalah Data Tidak Muncul

1. **Data kelas kosong**
   - Pastikan ada data kelas di database Laravel
   - Cek apakah user yang login memiliki role "guru"
   - Cek response API di console debug

2. **Data absensi kosong**
   - Pastikan ada data murid di kelas tersebut
   - Cek apakah tanggal hari ini sudah ada data absensi
   - Cek struktur response API

### Debug Mode

Untuk melihat log API request/response, set `enableDebugLogs = true` di `api_config.dart`:

```dart
static const bool enableDebugLogs = true;
```

## 📋 Fitur yang Tersedia

- ✅ Login dengan NIP dan password
- ✅ Dashboard guru dengan informasi kelas
- ✅ Daftar absensi per kelas
- ✅ Update status absensi (Hadir, Sakit, Izin, Alpha, Terlambat)
- ✅ Scan QR code untuk absensi
- ✅ Refresh data dengan pull-to-refresh
- ✅ Error handling yang baik
- ✅ Loading states

## 🔐 Keamanan

- Token authentication menggunakan Laravel Sanctum
- Token disimpan di SharedPreferences
- Auto logout jika token expired
- Validasi input di semua form

## 📱 Kompatibilitas

- Android: API level 21+ (Android 5.0+)
- iOS: iOS 11.0+
- Web: Chrome, Firefox, Safari
- Desktop: Windows, macOS, Linux

## 🛠️ Dependencies

```yaml
dependencies:
  flutter:
    sdk: flutter
  http: ^1.1.0
  shared_preferences: ^2.2.2
  connectivity_plus: ^5.0.2
  intl: ^0.18.1
```

## 📞 Support

Jika mengalami masalah:

1. Cek log error di console
2. Pastikan konfigurasi API URL benar
3. Cek apakah Laravel backend berjalan dengan baik
4. Restart aplikasi Flutter dan Laravel server

## 🔄 Update Aplikasi

Untuk update aplikasi:

1. Pull kode terbaru dari repository
2. Jalankan `flutter pub get`
3. Restart aplikasi dengan `flutter run`

---

**Catatan**: Pastikan Laravel backend sudah berjalan sebelum menjalankan aplikasi Flutter.
