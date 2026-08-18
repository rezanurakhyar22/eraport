# 🔒 Setup Apache Production - E-Rapor SMK Multistudi High School Batam

## 📋 Daftar Isi

1. [Persiapan](#1-persiapan)
2. [Konfigurasi Apache](#2-konfigurasi-apache)
3. [Konfigurasi Laravel](#3-konfigurasi-laravel)
4. [Security Hardening](#4-security-hardening)
5. [Optimasi Performance](#5-optimasi-performance)
6. [Testing & Verifikasi](#6-testing--verifikasi)
7. [Monitoring](#7-monitoring)

---

## 1. Persiapan

### 1.1 Backup

Sebelum melakukan perubahan, backup file-file penting:

```powershell
# Backup .env
Copy-Item .env .env.backup

# Backup .htaccess
Copy-Item public\.htaccess public\.htaccess.backup
```

### 1.2 Pastikan Apache Running

1. Buka XAMPP Control Panel
2. Pastikan Apache sudah running (hijau)
3. Jika belum, klik "Start" pada Apache

### 1.3 Cek Module Apache

Pastikan module-module berikut aktif di `C:\xampp\apache\conf\httpd.conf`:

```apache
LoadModule rewrite_module modules/mod_rewrite.so
LoadModule headers_module modules/mod_headers.so
LoadModule expires_module modules/mod_expires.so
LoadModule deflate_module modules/mod_deflate.so
```

---

## 2. Konfigurasi Apache

### 2.1 Edit httpd.conf

**Lokasi:** `C:\xampp\apache\conf\httpd.conf`

#### A. Set Port dan Listen Address

```apache
# Untuk production, gunakan port 80 (HTTP) atau 443 (HTTPS)
Listen 0.0.0.0:80

# Atau jika port 80 terpakai, gunakan port lain
Listen 0.0.0.0:8080
```

#### B. Set ServerName

```apache
# Ganti dengan IP publik atau domain Anda
ServerName 103.248.199.170:80
# atau
ServerName 103.248.199.170:8080
```

#### C. Pastikan AllowOverride All

```apache
<Directory "C:/xampp/htdocs">
    Options Indexes FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>
```

#### D. Disable Server Signature

```apache
ServerTokens Prod
ServerSignature Off
```

### 2.2 Restart Apache

Setelah edit `httpd.conf`, restart Apache:
- XAMPP Control Panel → Stop Apache → Start Apache

---

## 3. Konfigurasi Laravel

### 3.1 Update .env untuk Production

Edit file `.env`:

```env
APP_NAME="E-Rapor SMK Multistudi High School Batam"
APP_ENV=production
APP_DEBUG=false
APP_URL=http://103.248.199.170:8080/eraportmhs
# atau jika menggunakan HTTPS:
# APP_URL=https://103.248.199.170/eraportmhs

# Database Configuration
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=eraportmhs
DB_USERNAME=root
DB_PASSWORD=

# Session Configuration
SESSION_DRIVER=file
SESSION_LIFETIME=120

# Cache Configuration
CACHE_DRIVER=file
```

### 3.2 Generate Application Key

```bash
php artisan key:generate
```

### 3.3 Optimize Laravel untuk Production

```bash
# Clear semua cache
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear

# Cache untuk production
php artisan config:cache
php artisan route:cache


```

### 3.4 Set Permissions (Jika di Linux)

```bash
chmod -R 755 storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
chmod 644 .env
```

---

## 4. Security Hardening

### 4.1 Security Headers

File `public/.htaccess` sudah dikonfigurasi dengan security headers lengkap:
- ✅ X-Frame-Options
- ✅ X-Content-Type-Options
- ✅ X-XSS-Protection
- ✅ Referrer-Policy
- ✅ Permissions-Policy
- ✅ Server Signature Removal

### 4.2 File Protection

File-file sensitif sudah dilindungi:
- ✅ `.env` tidak bisa diakses
- ✅ Folder `storage`, `bootstrap`, `vendor` tidak bisa diakses
- ✅ File konfigurasi tidak bisa diakses

### 4.3 Firewall Configuration

**Windows Firewall:**

1. Buka Windows Firewall dengan Advanced Security
2. Inbound Rules → New Rule
3. Port → TCP → Port 80 (HTTP) atau 8080
4. Allow connection
5. Beri nama: "Apache HTTP Server - E-Rapor"

**Atau gunakan script:**
```powershell
# Run as Administrator
.\setup_firewall.bat
```

### 4.4 SSL/HTTPS (Recommended untuk Production)

Untuk keamanan maksimal, gunakan HTTPS:

1. **Dapatkan SSL Certificate:**
   - Let's Encrypt (gratis)
   - Cloudflare (gratis)
   - Atau beli dari provider SSL

2. **Setup SSL di Apache:**
   - Install mod_ssl
   - Konfigurasi virtual host dengan SSL
   - Redirect HTTP ke HTTPS

**Contoh konfigurasi HTTPS:**
```apache
<VirtualHost *:443>
    ServerName 103.248.199.170
    DocumentRoot "C:/xampp/htdocs/eraportmhs/public"
    
    SSLEngine on
    SSLCertificateFile "C:/xampp/apache/conf/ssl/server.crt"
    SSLCertificateKeyFile "C:/xampp/apache/conf/ssl/server.key"
    
    <Directory "C:/xampp/htdocs/eraportmhs/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>

# Redirect HTTP ke HTTPS
<VirtualHost *:80>
    ServerName 103.248.199.170
    Redirect permanent / https://103.248.199.170/
</VirtualHost>
```

---

## 5. Optimasi Performance

### 5.1 Enable Compression

File `public/.htaccess` sudah dikonfigurasi dengan mod_deflate untuk kompresi.

### 5.2 Enable Caching

File `public/.htaccess` sudah dikonfigurasi dengan mod_expires untuk caching static files.

### 5.3 PHP Optimization

Edit `C:\xampp\php\php.ini`:

```ini
# Memory limit
memory_limit = 256M

# Max execution time
max_execution_time = 300

# Upload max filesize
upload_max_filesize = 10M
post_max_size = 10M

# OPcache (untuk production)
opcache.enable=1
opcache.memory_consumption=128
opcache.interned_strings_buffer=8
opcache.max_accelerated_files=4000
opcache.revalidate_freq=2
opcache.fast_shutdown=1
```

### 5.4 Database Optimization

Pastikan database sudah dioptimasi:
- Index pada kolom yang sering di-query
- Regular maintenance (optimize tables)

---

## 6. Testing & Verifikasi

### 6.1 Test Akses Aplikasi

1. **Via Localhost:**
   ```
   http://localhost:8080/eraportmhs
   ```

2. **Via IP Lokal:**
   ```
   http://192.168.x.x:8080/eraportmhs
   ```

3. **Via IP Publik:**
   ```
   http://103.248.199.170:8080/eraportmhs
   ```

### 6.2 Test Security Headers

Gunakan tool online untuk cek security headers:
- https://securityheaders.com
- https://observatory.mozilla.org

**Header yang harus ada:**
- ✅ X-Frame-Options
- ✅ X-Content-Type-Options
- ✅ X-XSS-Protection
- ✅ Referrer-Policy

### 6.3 Test File Protection

Coba akses file sensitif dari browser:
- ❌ `http://103.248.199.170:8080/eraportmhs/.env` → Harus 403 Forbidden
- ❌ `http://103.248.199.170:8080/eraportmhs/storage/` → Harus 403 Forbidden
- ❌ `http://103.248.199.170:8080/eraportmhs/vendor/` → Harus 403 Forbidden

### 6.4 Test Performance

Gunakan tool untuk test performance:
- Google PageSpeed Insights
- GTmetrix
- Pingdom

---

## 7. Monitoring

### 7.1 Error Logs

**Apache Error Log:**
```
C:\xampp\apache\logs\error.log
```

**Laravel Log:**
```
storage\logs\laravel.log
```

**Cara monitor:**
```powershell
# Apache log (tail)
Get-Content "C:\xampp\apache\logs\error.log" -Tail 50 -Wait

# Laravel log (tail)
Get-Content "storage\logs\laravel.log" -Tail 50 -Wait
```

### 7.2 Access Logs

**Apache Access Log:**
```
C:\xampp\apache\logs\access.log
```

### 7.3 Resource Monitoring

Monitor penggunaan resource:
- CPU usage
- Memory usage
- Disk space
- Network traffic

**Windows:**
- Task Manager
- Resource Monitor
- Performance Monitor

---

## 8. Checklist Production

### ✅ Konfigurasi Apache
- [ ] Port sudah dikonfigurasi (80 atau 8080)
- [ ] ServerName sudah di-set
- [ ] mod_rewrite aktif
- [ ] mod_headers aktif
- [ ] AllowOverride All
- [ ] ServerSignature Off

### ✅ Konfigurasi Laravel
- [ ] APP_ENV=production
- [ ] APP_DEBUG=false
- [ ] APP_URL sudah benar
- [ ] Application key sudah di-generate
- [ ] Config, route, view sudah di-cache

### ✅ Security
- [ ] Security headers aktif
- [ ] File sensitif dilindungi
- [ ] Folder sensitif dilindungi
- [ ] Firewall sudah dikonfigurasi
- [ ] SSL/HTTPS (jika memungkinkan)

### ✅ Performance
- [ ] Compression aktif
- [ ] Caching aktif
- [ ] OPcache aktif
- [ ] Database sudah dioptimasi

### ✅ Testing
- [ ] Aplikasi bisa diakses
- [ ] Login berfungsi
- [ ] Fitur utama berfungsi
- [ ] Security headers terverifikasi
- [ ] File protection terverifikasi

---

## 9. Troubleshooting

### Masalah: Error 403 Forbidden

**Solusi:**
1. Cek AllowOverride All di httpd.conf
2. Cek permissions folder
3. Cek .htaccess tidak ada error

### Masalah: Error 500 Internal Server Error

**Solusi:**
1. Cek error log Apache
2. Cek error log Laravel
3. Cek APP_DEBUG=true untuk detail error
4. Cek .env sudah benar

### Masalah: CSS/JS tidak dimuat

**Solusi:**
1. Cek APP_URL di .env sudah benar
2. Clear cache: `php artisan config:clear`
3. Cek path asset di browser (F12 → Network)

### Masalah: Database connection error

**Solusi:**
1. Cek kredensial database di .env
2. Cek MySQL service running
3. Cek database sudah dibuat
4. Test koneksi: `php artisan tinker` → `DB::connection()->getPdo();`

---

## 10. Maintenance

### Regular Maintenance

1. **Backup Database:**
   ```bash
   mysqldump -u root -p eraportmhs > backup_$(date +%Y%m%d).sql
   ```

2. **Clear Logs:**
   - Clear Laravel log jika terlalu besar
   - Clear Apache log jika terlalu besar

3. **Update Dependencies:**
   ```bash
   composer update --no-dev
   ```

4. **Optimize Database:**
   ```sql
   OPTIMIZE TABLE nama_tabel;
   ```

---

## 📞 Support

Jika ada masalah, cek:
1. Error log Apache dan Laravel
2. Dokumentasi di folder project
3. File troubleshooting yang tersedia

---

**Dibuat:** $(date)  
**Versi:** 1.0  
**Aplikasi:** E-Rapor SMK Multistudi High School Batam

