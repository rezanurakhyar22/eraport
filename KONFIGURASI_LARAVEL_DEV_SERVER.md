# 🔧 Konfigurasi Laravel Development Server untuk Koneksi Jaringan

## 🎯 Tujuan

Dokumen ini menjelaskan **di mana dan bagaimana** mengkonfigurasi Laravel Development Server agar bisa diakses dari komputer lain di jaringan (LAN) atau dari internet.

---

## 📍 Lokasi Konfigurasi

### 1. **Script Start Server** (Paling Mudah) ⭐

**File:**
```
C:\xampp\htdocs\eraportmhs\start_server.bat
```

**Konfigurasi:**
```batch
REM Set IP dan Port
set SERVER_HOST=192.168.8.245    ← GANTI INI dengan IP komputer Anda
set SERVER_PORT=8000              ← GANTI INI jika port berbeda
```

**Cara Edit:**
1. Buka file `start_server.bat` dengan text editor
2. Ganti `192.168.8.245` dengan IP komputer Anda
3. Ganti `8000` dengan port yang diinginkan (jika perlu)
4. Simpan file
5. Jalankan script dengan double-click

**Cek IP Komputer Anda:**
```cmd
ipconfig
```
Lihat **IPv4 Address** (contoh: `192.168.1.100`)

---

### 2. **Environment Variables di .env**

**File:**
```
C:\xampp\htdocs\eraportmhs\.env
```

**Tambahkan baris berikut:**
```env
SERVER_HOST=192.168.8.245
SERVER_PORT=8000
```

**Cara Edit:**
1. Buka file `.env` dengan text editor
2. Tambahkan baris `SERVER_HOST` dan `SERVER_PORT`
3. Ganti dengan IP dan port yang sesuai
4. Simpan file

**Catatan:** Jika sudah ada di `.env`, server akan otomatis menggunakan nilai ini saat menjalankan `php artisan serve` tanpa parameter.

---

### 3. **Command Line (Saat Menjalankan)**

**Format:**
```bash
php artisan serve --host=IP_ADDRESS --port=PORT
```

**Contoh:**
```bash
php artisan serve --host=192.168.8.245 --port=8000
```

**Untuk Semua Interface (0.0.0.0):**
```bash
php artisan serve --host=0.0.0.0 --port=8000
```
- `0.0.0.0` = Mendengarkan di semua network interface
- Bisa diakses via localhost, IP lokal, atau IP publik

---

### 4. **ServeCommand.php** (Advanced - Tidak Disarankan)

**File:**
```
vendor/laravel/framework/src/Illuminate/Foundation/Console/ServeCommand.php
```

**⚠️ PERINGATAN:** 
- File ini adalah bagian dari Laravel framework
- **JANGAN** edit file ini kecuali Anda tahu apa yang Anda lakukan
- Perubahan akan hilang saat update Laravel
- Gunakan opsi 1, 2, atau 3 di atas

**Default Values (Baris 352-353):**
```php
['host', null, InputOption::VALUE_OPTIONAL, 'The host address to serve the application on', Env::get('SERVER_HOST', '127.0.0.1')],
['port', null, InputOption::VALUE_OPTIONAL, 'The port to serve the application on', Env::get('SERVER_PORT')],
```

---

## 🔐 Konfigurasi Firewall

### Windows Firewall

Agar server bisa diakses dari komputer lain, **WAJIB** buka port di firewall.

#### A. Via Script (Paling Mudah)

**File:**
```
C:\xampp\htdocs\eraportmhs\setup_firewall.bat
```

**Cara:**
1. Klik kanan pada `setup_firewall.bat`
2. Pilih **"Run as administrator"**
3. Ikuti instruksi di layar

#### B. Manual via Windows Firewall

**Langkah-langkah:**
1. Buka **Windows Defender Firewall**
2. Klik **"Advanced settings"**
3. Klik **"Inbound Rules"** → **"New Rule"**
4. Pilih **"Port"** → Next
5. Pilih **"TCP"** → **"Specific local ports"** → Masukkan `8000` → Next
6. Pilih **"Allow the connection"** → Next
7. Centang semua (Domain, Private, Public) → Next
8. Beri nama: **"Laravel Dev Server Port 8000"** → Finish

**Untuk Port Lain:**
- Ulangi langkah di atas dengan port yang berbeda (8001, 8002, dll)

---

## 🌐 Konfigurasi APP_URL

Setelah server bisa diakses, pastikan `APP_URL` di `.env` sesuai.

**File:**
```
C:\xampp\htdocs\eraportmhs\.env
```

**Konfigurasi:**
```env
# Untuk Laravel Dev Server
APP_URL=http://192.168.8.245:8000

# Atau jika menggunakan domain
APP_URL=http://eraport.local:8000
```

**Setelah Edit:**
```bash
php artisan config:clear
php artisan config:cache
```

---

## 📋 Checklist Konfigurasi

### ✅ Step-by-Step Setup

1. **Cek IP Komputer:**
   ```cmd
   ipconfig
   ```
   Catat **IPv4 Address** (contoh: `192.168.8.245`)

2. **Edit start_server.bat:**
   - Buka: `C:\xampp\htdocs\eraportmhs\start_server.bat`
   - Ganti `SERVER_HOST` dengan IP komputer Anda
   - Simpan

3. **Edit .env:**
   - Buka: `C:\xampp\htdocs\eraportmhs\.env`
   - Set `APP_URL=http://IP_ANDA:8000`
   - Tambahkan (opsional): `SERVER_HOST=IP_ANDA` dan `SERVER_PORT=8000`
   - Simpan

4. **Buka Firewall:**
   - Jalankan `setup_firewall.bat` sebagai Administrator
   - Atau buka port 8000 secara manual

5. **Clear Cache:**
   ```bash
   php artisan config:clear
   php artisan cache:clear
   ```

6. **Jalankan Server:**
   - Double-click `start_server.bat`
   - Atau jalankan: `php artisan serve --host=IP_ANDA --port=8000`

7. **Test Koneksi:**
   - Dari komputer lain: `http://IP_ANDA:8000`
   - Dari komputer sendiri: `http://localhost:8000` atau `http://IP_ANDA:8000`

---

## 🔍 Troubleshooting

### Problem: Server tidak bisa diakses dari komputer lain

**Penyebab & Solusi:**

1. **Firewall memblokir port**
   - ✅ Buka port 8000 di Windows Firewall
   - ✅ Jalankan `setup_firewall.bat` sebagai Administrator

2. **IP salah atau tidak sesuai**
   - ✅ Cek IP dengan `ipconfig`
   - ✅ Pastikan IP di `start_server.bat` sesuai dengan IP komputer

3. **Server hanya listen di localhost**
   - ✅ Pastikan menggunakan IP (bukan `127.0.0.1`)
   - ✅ Atau gunakan `0.0.0.0` untuk semua interface

4. **Port sudah digunakan**
   - ✅ Cek port dengan: `netstat -ano | findstr :8000`
   - ✅ Ganti port di `start_server.bat` (contoh: 8001)

5. **Router/Network memblokir**
   - ✅ Pastikan komputer lain dalam jaringan yang sama
   - ✅ Cek apakah ada firewall di router

---

### Problem: CSS/JS tidak muncul saat akses dari komputer lain

**Penyebab:** `APP_URL` di `.env` masih menggunakan localhost atau IP lama.

**Solusi:**
1. Edit `.env`:
   ```env
   APP_URL=http://192.168.8.245:8000
   ```

2. Clear cache:
   ```bash
   php artisan config:clear
   php artisan view:clear
   ```

3. Hard refresh browser (Ctrl+F5)

---

### Problem: "Connection refused" atau "Connection timeout"

**Cek:**
1. Apakah server sudah running?
   ```cmd
   netstat -ano | findstr :8000
   ```
   Harus muncul baris dengan `LISTENING`

2. Apakah IP sudah benar?
   ```cmd
   ipconfig
   ```
   Bandingkan dengan IP di `start_server.bat`

3. Apakah firewall sudah dibuka?
   - Buka Windows Firewall
   - Cek apakah rule untuk port 8000 sudah ada

4. Test dari komputer sendiri dulu:
   ```
   http://192.168.8.245:8000
   ```
   Jika bisa, berarti server OK, masalah di network/firewall

---

## 📝 Contoh Konfigurasi Lengkap

### start_server.bat
```batch
@echo off
REM Set IP dan Port
set SERVER_HOST=192.168.8.245    ← IP komputer Anda
set SERVER_PORT=8000             ← Port server

echo Menjalankan server di: http://%SERVER_HOST%:%SERVER_PORT%
php artisan serve --host=%SERVER_HOST% --port=%SERVER_PORT%
```

### .env
```env
APP_URL=http://192.168.8.245:8000
SERVER_HOST=192.168.8.245
SERVER_PORT=8000
```

### Command Line
```bash
php artisan serve --host=192.168.8.245 --port=8000
```

---

## 🎯 Ringkasan Lokasi Konfigurasi

| Konfigurasi | Lokasi File | Prioritas |
|------------|-------------|-----------|
| **Host & Port** | `start_server.bat` (baris 15-16) | ⭐⭐⭐ Paling Mudah |
| **Host & Port** | `.env` (SERVER_HOST, SERVER_PORT) | ⭐⭐ |
| **Host & Port** | Command line (`--host`, `--port`) | ⭐ |
| **Firewall** | `setup_firewall.bat` | ⭐⭐⭐ Wajib |
| **APP_URL** | `.env` (APP_URL) | ⭐⭐⭐ Wajib |

---

## ⚠️ Catatan Penting

1. **IP Address:**
   - Gunakan IP lokal (192.168.x.x) untuk akses LAN
   - IP bisa berubah saat restart komputer (gunakan static IP jika perlu)
   - Cek IP dengan `ipconfig` setiap kali

2. **Firewall:**
   - **WAJIB** buka port di firewall agar bisa diakses dari luar
   - Port default: 8000
   - Bisa menggunakan port lain (8001, 8002, dll)

3. **APP_URL:**
   - Harus sesuai dengan URL akses
   - Jika IP berubah, update `APP_URL` di `.env`
   - Clear cache setelah edit

4. **Security:**
   - Laravel Dev Server **HANYA untuk development**
   - **JANGAN** gunakan di production
   - Jangan expose ke internet tanpa proteksi

---

## 🚀 Quick Start

**Cara Tercepat untuk Setup:**

1. **Cek IP:**
   ```cmd
   ipconfig
   ```

2. **Edit start_server.bat:**
   - Ganti IP di baris 15

3. **Edit .env:**
   - Set `APP_URL=http://IP_ANDA:8000`

4. **Buka Firewall:**
   - Run `setup_firewall.bat` as Administrator

5. **Jalankan:**
   - Double-click `start_server.bat`

6. **Test:**
   - Dari komputer lain: `http://IP_ANDA:8000`

---

**Dibuat:** $(date)  
**Versi:** 1.0  
**Aplikasi:** E-Rapor SMK Multistudi High School Batam

