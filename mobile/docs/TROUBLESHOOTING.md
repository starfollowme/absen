# 🔧 Troubleshooting Guide - Flutter Absensi App

## 🚨 **Masalah Umum dan Solusi**

### 1. **"Request timeout. Cek koneksi Anda"**

#### **Penyebab:**
- Laravel backend tidak berjalan
- URL API salah
- Koneksi internet bermasalah
- Firewall memblokir koneksi

#### **Solusi:**
```bash
# 1. Pastikan Laravel backend berjalan
cd laravel-absen
php artisan serve --host=0.0.0.0 --port=8000

# 2. Test API di browser
http://localhost:8000/api/kelas

# 3. Cek konfigurasi API URL
# File: lib/config/api_config.dart
static const String baseUrl = localhostUrl; // http://localhost:8000/api
```

#### **Untuk Emulator Android:**
```dart
// Ganti ke emulator URL
static const String baseUrl = emulatorUrl; // http://10.0.2.2:8000/api
```

#### **Untuk Perangkat Fisik:**
```dart
// Ganti ke IP komputer Anda
static const String baseUrl = deviceUrl; // http://192.168.x.x:8000/api
```

### 2. **"Tidak ada nama" dan "NIP: Tidak ada NIP"**

#### **Penyebab:**
- User belum login
- Token expired
- Data user tidak ada di database
- API endpoint `/user` error

#### **Solusi:**
```bash
# 1. Cek data user di database
php artisan tinker
>>> App\Models\User::first();

# 2. Buat user baru jika tidak ada
php artisan tinker
>>> App\Models\User::create([
    'name' => 'Guru Test',
    'nip' => '198504152022011002',
    'email' => 'guru@test.com',
    'password' => 'password'
]);

# 3. Test API endpoint
curl -H "Authorization: Bearer {token}" http://localhost:8000/api/user
```

### 3. **"Format data tidak valid"**

#### **Penyebab:**
- Response API tidak sesuai format yang diharapkan
- Data parsing error
- Laravel Resource tidak mengembalikan format yang benar

#### **Solusi:**
```php
// 1. Cek UserResource format
// File: app/Http/Resources/UserResource.php
public function toArray(Request $request): array
{
    return [
        'id' => $this->id,
        'name' => $this->name,
        'nip' => $this->nip,
        'email' => $this->email,
        'no_telp' => $this->no_telp,
        'alamat' => $this->alamat,
    ];
}

// 2. Test API response
curl http://localhost:8000/api/user
```

### 4. **"Tidak dapat terhubung ke server"**

#### **Penyebab:**
- Laravel server tidak berjalan
- Port 8000 sudah digunakan
- Firewall memblokir

#### **Solusi:**
```bash
# 1. Cek apakah port 8000 sudah digunakan
netstat -ano | findstr :8000

# 2. Kill process yang menggunakan port 8000
taskkill /PID {PID} /F

# 3. Jalankan Laravel dengan port berbeda
php artisan serve --port=8001

# 4. Update API config
static const String baseUrl = 'http://localhost:8001/api';
```

### 5. **"Unauthorized" atau "Token expired"**

#### **Penyebab:**
- Token tidak valid
- Token sudah expired
- Token tidak tersimpan dengan benar

#### **Solusi:**
```bash
# 1. Clear token di Flutter
# Restart aplikasi atau logout

# 2. Cek token di database
php artisan tinker
>>> DB::table('personal_access_tokens')->get();

# 3. Clear expired tokens
php artisan tinker
>>> DB::table('personal_access_tokens')->where('expires_at', '<', now())->delete();
```

## 🔍 **Debug dan Testing**

### **1. Enable Debug Logs**
```dart
// File: lib/config/api_config.dart
static const bool enableDebugLogs = true;
```

### **2. Test API Connection**
```dart
// Di halaman login, klik "Test API Connection"
// Cek console untuk output detail
```

### **3. Console Logs yang Harus Muncul**
```
🔧 Debug Information:
📍 API Base URL: http://localhost:8000/api
⏱️ Timeout Duration: 30s
🐛 Debug Logs Enabled: true
🔐 User Logged In: false

🔍 Testing API Connection...
📍 API URL: http://localhost:8000/api

📚 Testing /kelas endpoint...
✅ Kelas Response: true
📊 Jumlah kelas: 3
```

### **4. Test Manual API Endpoints**
```bash
# Test login
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"nip":"198504152022011002","password":"password"}'

# Test user data
curl -H "Authorization: Bearer {token}" \
  http://localhost:8000/api/user

# Test kelas data
curl -H "Authorization: Bearer {token}" \
  http://localhost:8000/api/kelas
```

## 🛠️ **Perbaikan Otomatis**

### **1. Retry Mechanism**
- Aplikasi akan otomatis retry 3x jika terjadi timeout
- Delay 2 detik antara retry
- User dapat manual retry dengan tombol "Coba Lagi"

### **2. Error Recovery**
- Auto logout jika token expired
- Fallback data jika API gagal
- Graceful degradation untuk UI

### **3. Connection Testing**
- Test koneksi sebelum login
- Validasi API endpoint
- Feedback real-time untuk user

## 📱 **Platform Specific Issues**

### **Android Emulator**
```dart
// Gunakan 10.0.2.2 untuk localhost
static const String baseUrl = 'http://10.0.2.2:8000/api';
```

### **iOS Simulator**
```dart
// Gunakan localhost
static const String baseUrl = 'http://localhost:8000/api';
```

### **Physical Device**
```dart
// Gunakan IP komputer
static const String baseUrl = 'http://192.168.1.100:8000/api';
```

## 🔧 **Laravel Backend Issues**

### **1. Database Migration**
```bash
# Jalankan migration
php artisan migrate

# Reset database jika perlu
php artisan migrate:fresh --seed
```

### **2. CORS Issues**
```php
// File: config/cors.php
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => ['*'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
```

### **3. Sanctum Configuration**
```php
// File: config/sanctum.php
'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', sprintf(
    '%s%s',
    'localhost,localhost:3000,127.0.0.1,127.0.0.1:8000,::1',
    env('APP_URL') ? ','.parse_url(env('APP_URL'), PHP_URL_HOST) : ''
))),
```

## 📊 **Performance Issues**

### **1. Slow Loading**
- Cek koneksi internet
- Optimize database queries
- Enable caching

### **2. Memory Issues**
- Restart aplikasi
- Clear cache
- Check for memory leaks

## 🆘 **Emergency Fixes**

### **1. Reset Everything**
```bash
# Laravel
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan migrate:fresh --seed

# Flutter
flutter clean
flutter pub get
flutter run
```

### **2. Check Logs**
```bash
# Laravel logs
tail -f storage/logs/laravel.log

# Flutter logs
flutter logs
```

### **3. Network Issues**
```bash
# Test network connectivity
ping localhost
telnet localhost 8000
```

---

## 🎯 **Quick Fix Checklist**

- [ ] Laravel server berjalan di port 8000
- [ ] API URL benar di `api_config.dart`
- [ ] Database migration sudah dijalankan
- [ ] User data ada di database
- [ ] CORS dikonfigurasi dengan benar
- [ ] Token tersimpan dengan benar
- [ ] Debug logs enabled
- [ ] Network connectivity OK

## 📞 **Support**

Jika masalah masih berlanjut:
1. Cek console logs
2. Test API endpoints manual
3. Restart Laravel server
4. Restart Flutter app
5. Clear cache dan restart

**Happy Debugging! 🐛✨**
