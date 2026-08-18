# 📍 Lokasi Konfigurasi Server

## 🎯 Daftar Isi

1. [Laravel Development Server](#1-laravel-development-server)
2. [Apache/XAMPP Server](#2-apachexampp-server)
3. [Laravel Application Config](#3-laravel-application-config)
4. [Script Konfigurasi](#4-script-konfigurasi)

---

## 1. Laravel Development Server

### 📂 Lokasi File Konfigurasi

#### A. Command Handler (ServeCommand.php)
```
vendor/laravel/framework/src/Illuminate/Foundation/Console/ServeCommand.php
```
- **Fungsi:** Mengatur cara server dijalankan
- **Konfigurasi:** Hardcoded di dalam class (tidak ada file config terpisah)
- **Default Host:** `127.0.0.1` (dari environment variable `SERVER_HOST`)
- **Default Port:** `8000` (dari environment variable `SERVER_PORT`)

#### B. Server Router (server.php)
```
vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```
- **Fungsi:** Router untuk PHP built-in server
- **Lokasi Alternatif:** Bisa dibuat di root folder sebagai `server.php` (akan diprioritaskan)

#### C. Environment Variables
Konfigurasi host dan port bisa diatur melalui:
- **Command line:** `php artisan serve --host=192.168.8.245 --port=8000`
- **Environment variable:** `SERVER_HOST` dan `SERVER_PORT` di file `.env`
- **Script:** `start_server.bat` (mengatur host dan port)

---

## 2. Apache/XAMPP Server

### 📂 Lokasi File Konfigurasi Apache

#### A. Konfigurasi Utama (httpd.conf)
```
C:\xampp\apache\conf\httpd.conf
```
- **Fungsi:** Konfigurasi utama Apache
- **Isi Penting:**
  - Port Apache (default: 80)
  - Document Root
  - Module yang diaktifkan (mod_rewrite, dll)
  - Virtual Host

**Baris Penting untuk Laravel:**
```apache
# Pastikan mod_rewrite aktif
LoadModule rewrite_module modules/mod_rewrite.so

# Pastikan AllowOverride All
<Directory "C:/xampp/htdocs">
    Options Indexes FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>
```

#### B. Konfigurasi XAMPP Khusus (httpd-xampp.conf)
```
C:\xampp\apache\conf\extra\httpd-xampp.conf
```
- **Fungsi:** Konfigurasi khusus XAMPP
- **Isi:** Security settings, PHP handler, dll

#### C. Virtual Host (httpd-vhosts.conf)
```
C:\xampp\apache\conf\extra\httpd-vhosts.conf
```
- **Fungsi:** Konfigurasi virtual host
- **Contoh untuk Laravel:**
```apache
<VirtualHost *:80>
    ServerName eraport.local
    DocumentRoot "C:/xampp/htdocs/eraportmhs/public"
    <Directory "C:/xampp/htdocs/eraportmhs/public">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

#### D. .htaccess (Aplikasi)
```
C:\xampp\htdocs\eraportmhs\.htaccess
```
- **Fungsi:** Konfigurasi rewrite rules untuk aplikasi
- **Isi:** Redirect ke folder `public/`

---

## 3. Laravel Application Config

### 📂 Folder Konfigurasi Laravel

#### A. Environment File (.env)
```
C:\xampp\htdocs\eraportmhs\.env
```
- **Fungsi:** Konfigurasi environment aplikasi
- **Isi Penting:**
  ```env
  APP_URL=http://192.168.8.245:8000
  APP_ENV=local
  APP_DEBUG=true
  
  DB_HOST=127.0.0.1
  DB_PORT=3306
  DB_DATABASE=eraportmhs
  DB_USERNAME=root
  DB_PASSWORD=
  ```

#### B. Config Files (config/)
```
C:\xampp\htdocs\eraportmhs\config\
```

**File-file Penting:**
- **`app.php`** - Konfigurasi aplikasi (APP_URL, timezone, locale)
- **`database.php`** - Konfigurasi database
- **`session.php`** - Konfigurasi session
- **`cache.php`** - Konfigurasi cache
- **`ip_config.php`** - Referensi konfigurasi IP (tidak digunakan langsung)

**Contoh `config/app.php`:**
```php
'url' => env('APP_URL', 'http://localhost'),
```

---

## 4. Script Konfigurasi

### 📂 Script yang Tersedia

#### A. start_server.bat
```
C:\xampp\htdocs\eraportmhs\start_server.bat
```
- **Fungsi:** Script untuk menjalankan Laravel Development Server
- **Konfigurasi:** Edit baris `set SERVER_HOST` dan `set SERVER_PORT`

#### B. update_ip.php
```
C:\xampp\htdocs\eraportmhs\update_ip.php
```
- **Fungsi:** Script untuk update APP_URL di file `.env`
- **Cara:** `php update_ip.php`

#### C. setup_firewall.bat
```
C:\xampp\htdocs\eraportmhs\setup_firewall.bat
```
- **Fungsi:** Script untuk membuka port firewall
- **Cara:** Run as Administrator

---

## 🔧 Cara Mengubah Konfigurasi

### Untuk Laravel Development Server

**1. Via Command Line:**
```bash
php artisan serve --host=192.168.8.245 --port=8000
```

**2. Via Script:**
Edit file `start_server.bat`:
```batch
set SERVER_HOST=192.168.8.245
set SERVER_PORT=8000
```

**3. Via Environment Variable:**
Tambahkan di file `.env`:
```env
SERVER_HOST=192.168.8.245
SERVER_PORT=8000
```

### Untuk Apache/XAMPP

**1. Edit httpd.conf:**
- Buka: `C:\xampp\apache\conf\httpd.conf`
- Cari: `Listen 80` (ubah port jika perlu)
- Pastikan: `LoadModule rewrite_module modules/mod_rewrite.so` aktif
- Restart Apache setelah perubahan

**2. Edit httpd-vhosts.conf:**
- Buka: `C:\xampp\apache\conf\extra\httpd-vhosts.conf`
- Tambahkan virtual host sesuai kebutuhan
- Restart Apache

**3. Edit .htaccess:**
- Buka: `C:\xampp\htdocs\eraportmhs\.htaccess`
- Sesuaikan RewriteBase jika folder berubah

### Untuk Laravel Application

**1. Edit .env:**
```env
APP_URL=http://192.168.8.245:8000
DB_HOST=127.0.0.1
```

**2. Clear Cache:**
```bash
php artisan config:clear
php artisan cache:clear
```

**3. Rebuild Cache:**
```bash
php artisan config:cache
```

---

## 📋 Checklist Konfigurasi

### ✅ Laravel Development Server
- [ ] Host dan port sudah sesuai di `start_server.bat`
- [ ] APP_URL di `.env` sudah benar
- [ ] Cache sudah di-clear

### ✅ Apache/XAMPP
- [ ] mod_rewrite aktif di `httpd.conf`
- [ ] AllowOverride All di `httpd.conf`
- [ ] Document Root mengarah ke folder yang benar
- [ ] Port tidak conflict dengan aplikasi lain
- [ ] Apache sudah di-restart setelah perubahan

### ✅ Laravel Application
- [ ] APP_URL di `.env` sesuai dengan URL akses
- [ ] Database config di `.env` sudah benar
- [ ] Cache sudah di-clear dan di-rebuild

---

## 🆘 Troubleshooting

### Problem: Server tidak bisa diakses

**Cek:**
1. Apakah server sudah running?
2. Apakah port tidak digunakan aplikasi lain?
3. Apakah firewall memblokir port?
4. Apakah IP/host sudah benar?

**Solusi:**
```bash
# Cek port yang digunakan
netstat -ano | findstr :8000

# Cek firewall
# Jalankan: setup_firewall.bat (as Administrator)
```

### Problem: CSS/JS tidak muncul

**Cek:**
1. Apakah APP_URL di `.env` sudah benar?
2. Apakah menggunakan `asset()` helper di view?
3. Apakah cache sudah di-clear?

**Solusi:**
```bash
php artisan config:clear
php artisan view:clear
# Hard refresh browser (Ctrl+F5)
```

---

## 📝 Catatan Penting

1. **Laravel Development Server:**
   - Konfigurasi tidak ada file terpisah
   - Diatur via command line atau environment variable
   - Default: `127.0.0.1:8000`

2. **Apache/XAMPP:**
   - Konfigurasi ada di `C:\xampp\apache\conf\`
   - **WAJIB restart Apache** setelah perubahan
   - Backup file sebelum edit

3. **Laravel Application:**
   - Konfigurasi utama di `.env`
   - File di `config/` adalah default (baca dari `.env`)
   - **WAJIB clear cache** setelah edit `.env`

---

**Dibuat:** $(date)  
**Versi:** 1.0  
**Lokasi Aplikasi:** `C:\xampp\htdocs\eraportmhs`

