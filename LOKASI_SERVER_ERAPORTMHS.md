# 📍 Lokasi Server E-Rapor SMK Multistudi High School Batam

## 🎯 Informasi Umum

Aplikasi **E-Rapor SMK Multistudi High School Batam** (eraportmhs) adalah aplikasi web berbasis Laravel yang dapat dijalankan dengan dua cara:
1. **Apache/XAMPP Server** (Production/Development)
2. **Laravel Development Server** (Development only)

---

## 📂 Lokasi File Aplikasi

### Root Folder Aplikasi
```
C:\xampp\htdocs\eraportmhs
```

**Struktur Folder:**
```
C:\xampp\htdocs\eraportmhs\
├── app\                    # Application logic
├── bootstrap\              # Bootstrap files
├── config\                 # Configuration files
├── database\              # Database migrations & seeders
├── public\                 # ⭐ PUBLIC FOLDER (Document Root)
│   ├── index.php          # Entry point aplikasi
│   ├── css\               # CSS files
│   ├── js\                # JavaScript files
│   └── images\            # Image files
├── resources\             # Views, assets
├── routes\                # Route definitions
├── storage\               # Storage (logs, cache, sessions)
├── vendor\                # Composer dependencies
├── .env                   # Environment configuration
├── .htaccess              # Apache rewrite rules
├── artisan                # Artisan command line
└── composer.json          # Composer dependencies
```

---

## 🌐 Lokasi Server (Cara Akses)

### 1. Apache/XAMPP Server

#### A. Document Root Apache
```
C:\xampp\apache\conf\httpd.conf
```
**Konfigurasi:**
```apache
DocumentRoot "C:/xampp/htdocs"
<Directory "C:/xampp/htdocs">
    Options Indexes FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>
```

#### B. URL Akses Aplikasi

**Via Localhost:**
```
http://localhost/eraportmhs
http://localhost:8080/eraportmhs  (jika port 8080)
```

**Via IP Address:**
```
http://192.168.8.245/eraportmhs
http://192.168.8.245:8080/eraportmhs
```

**Via Domain (jika dikonfigurasi):**
```
http://eraport.local
https://eraport.domain.com
```

#### C. Public Folder (Entry Point)
```
C:\xampp\htdocs\eraportmhs\public\
```
- **File Utama:** `public/index.php`
- **Fungsi:** Entry point semua request ke aplikasi Laravel

---

### 2. Laravel Development Server

#### A. Lokasi Server (Runtime)
Server **tidak memiliki lokasi fisik** - berjalan di memori saat aktif.

**File-file Terkait:**
- `artisan` - Entry point command
- `vendor/laravel/framework/.../ServeCommand.php` - Command handler
- `vendor/laravel/framework/.../server.php` - Router

#### B. URL Akses Aplikasi

**Via Command:**
```bash
php artisan serve --host=192.168.8.245 --port=8000
```

**URL Akses:**
```
http://192.168.8.245:8000
http://127.0.0.1:8000  (localhost)
```

#### C. Document Root (Laravel Dev Server)
```
C:\xampp\htdocs\eraportmhs\public\
```
- Server otomatis menggunakan folder `public/` sebagai document root
- Tidak perlu konfigurasi tambahan

---

## 🔧 Konfigurasi Server

### 1. Apache/XAMPP Configuration

#### File Konfigurasi Apache:
```
C:\xampp\apache\conf\httpd.conf
```

**Baris Penting:**
```apache
# Port Apache
Listen 80
# atau
Listen 8080

# Document Root
DocumentRoot "C:/xampp/htdocs"

# Allow .htaccess
<Directory "C:/xampp/htdocs">
    AllowOverride All
</Directory>

# Enable mod_rewrite
LoadModule rewrite_module modules/mod_rewrite.so
```

#### File .htaccess Aplikasi:
```
C:\xampp\htdocs\eraportmhs\.htaccess
```

**Isi:**
```apache
RewriteBase /eraportmhs/
RewriteCond %{REQUEST_URI} !^/eraportmhs/public/
RewriteRule ^(.*)$ public/$1 [L]
```

---

### 2. Laravel Development Server Configuration

#### Script Start Server:
```
C:\xampp\htdocs\eraportmhs\start_server.bat
```

**Isi:**
```batch
set SERVER_HOST=192.168.8.245
set SERVER_PORT=8000
php artisan serve --host=%SERVER_HOST% --port=%SERVER_PORT%
```

---

## 📋 Cara Menjalankan Server

### Opsi 1: Apache/XAMPP (Recommended untuk Production)

**1. Start Apache di XAMPP Control Panel:**
- Buka XAMPP Control Panel
- Klik "Start" pada Apache
- Pastikan status "Running"

**2. Akses Aplikasi:**
```
http://localhost/eraportmhs
```

**3. Jika Port Berbeda:**
```
http://localhost:8080/eraportmhs
```

---

### Opsi 2: Laravel Development Server

**1. Via Script (Paling Mudah):**
```bash
# Double-click file:
start_server.bat
```

**2. Via Command Line:**
```bash
cd C:\xampp\htdocs\eraportmhs
php artisan serve --host=192.168.8.245 --port=8000
```

**3. Akses Aplikasi:**
```
http://192.168.8.245:8000
```

---

## 🗺️ Peta Lokasi Lengkap

### File-File Penting

| File/Folder | Lokasi | Fungsi |
|------------|--------|--------|
| **Root Aplikasi** | `C:\xampp\htdocs\eraportmhs` | Folder utama aplikasi |
| **Public Folder** | `C:\xampp\htdocs\eraportmhs\public` | Document root, entry point |
| **Entry Point** | `C:\xampp\htdocs\eraportmhs\public\index.php` | File pertama yang dijalankan |
| **.htaccess** | `C:\xampp\htdocs\eraportmhs\.htaccess` | Apache rewrite rules |
| **.env** | `C:\xampp\htdocs\eraportmhs\.env` | Konfigurasi environment |
| **Artisan** | `C:\xampp\htdocs\eraportmhs\artisan` | Command line tool |
| **Apache Config** | `C:\xampp\apache\conf\httpd.conf` | Konfigurasi Apache |
| **Start Script** | `C:\xampp\htdocs\eraportmhs\start_server.bat` | Script start Laravel server |

---

## 🔍 Cara Mengecek Lokasi Server

### 1. Cek Lokasi File Aplikasi

**Via Command Prompt:**
```cmd
cd C:\xampp\htdocs\eraportmhs
dir
```

**Via File Explorer:**
- Buka: `C:\xampp\htdocs\eraportmhs`
- Pastikan ada folder `public`, `app`, `config`, dll.

### 2. Cek Apache Document Root

**Buka file:**
```
C:\xampp\apache\conf\httpd.conf
```

**Cari baris:**
```apache
DocumentRoot "C:/xampp/htdocs"
```

### 3. Cek URL Akses

**Test di Browser:**
```
http://localhost/eraportmhs
http://192.168.8.245/eraportmhs
http://192.168.8.245:8000
```

---

## ⚙️ Konfigurasi URL

### File .env
```
C:\xampp\htdocs\eraportmhs\.env
```

**Baris Penting:**
```env
# Untuk Apache
APP_URL=http://192.168.8.245/eraportmhs

# Untuk Laravel Dev Server
APP_URL=http://192.168.8.245:8000
```

**Setelah Edit .env:**
```bash
php artisan config:clear
php artisan config:cache
```

---

## 🆚 Perbandingan Server

| Aspek | Apache/XAMPP | Laravel Dev Server |
|-------|--------------|-------------------|
| **Lokasi** | `C:\xampp\apache\` | Runtime (memory) |
| **Document Root** | `C:\xampp\htdocs\eraportmhs\public` | `C:\xampp\htdocs\eraportmhs\public` |
| **URL Default** | `http://localhost/eraportmhs` | `http://127.0.0.1:8000` |
| **Port** | 80 atau 8080 | 8000 (default) |
| **Konfigurasi** | `httpd.conf` | Command line |
| **Production** | ✅ Ya | ❌ Tidak |
| **Performance** | ✅ Cepat | ⚠️ Lambat |

---

## 📝 Kesimpulan

### Lokasi Server E-Rapor:

1. **File Aplikasi:**
   ```
   C:\xampp\htdocs\eraportmhs
   ```

2. **Document Root (Entry Point):**
   ```
   C:\xampp\htdocs\eraportmhs\public
   ```

3. **URL Akses:**
   - **Apache:** `http://localhost/eraportmhs` atau `http://IP/eraportmhs`
   - **Laravel Dev Server:** `http://IP:8000`

4. **Konfigurasi:**
   - **Apache:** `C:\xampp\apache\conf\httpd.conf`
   - **Laravel:** `C:\xampp\htdocs\eraportmhs\.env`

---

## 🆘 Troubleshooting

### Problem: Server tidak bisa diakses

**Cek:**
1. Apakah Apache/Laravel server sudah running?
2. Apakah port tidak digunakan aplikasi lain?
3. Apakah firewall memblokir?
4. Apakah URL sudah benar?

**Solusi:**
```bash
# Cek port yang digunakan
netstat -ano | findstr :80
netstat -ano | findstr :8000

# Cek Apache status
# Buka XAMPP Control Panel

# Cek Laravel server
# Lihat terminal/command prompt
```

### Problem: 404 Not Found

**Cek:**
1. Apakah `.htaccess` ada dan benar?
2. Apakah `mod_rewrite` aktif di Apache?
3. Apakah `APP_URL` di `.env` sudah benar?

**Solusi:**
```bash
# Clear cache
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Rebuild cache
php artisan config:cache
php artisan route:cache
```

---

**Dibuat:** $(date)  
**Versi:** 1.0  
**Aplikasi:** E-Rapor SMK Multistudi High School Batam  
**Lokasi:** `C:\xampp\htdocs\eraportmhs`

