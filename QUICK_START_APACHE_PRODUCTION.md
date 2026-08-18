# 🚀 Quick Start - Apache Production Setup

## Langkah Cepat Setup Apache untuk Production

### ⚡ Langkah 1: Jalankan Script Setup

```powershell
# Double-click atau jalankan di Command Prompt
setup_apache_production.bat
```

Script ini akan:
- ✅ Backup file konfigurasi
- ✅ Generate application key
- ✅ Clear dan cache config
- ✅ Optimize Laravel untuk production

---

### ⚡ Langkah 2: Edit .env untuk Production

Buka file `.env` dan pastikan:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=http://103.248.199.170:8080/eraportmhs
# Ganti dengan IP/domain Anda
```

---

### ⚡ Langkah 3: Konfigurasi Apache

#### A. Edit httpd.conf

**Lokasi:** `C:\xampp\apache\conf\httpd.conf`

**Cari dan edit:**

```apache
# Set port (80 untuk HTTP, 8080 jika port 80 terpakai)
Listen 0.0.0.0:8080

# Set ServerName
ServerName 103.248.199.170:8080
# Ganti dengan IP Anda

# Pastikan mod_rewrite aktif
LoadModule rewrite_module modules/mod_rewrite.so

# Pastikan AllowOverride All
<Directory "C:/xampp/htdocs">
    Options Indexes FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>

# Disable server signature
ServerTokens Prod
ServerSignature Off
```

#### B. Restart Apache

- XAMPP Control Panel → Stop Apache → Start Apache

---

### ⚡ Langkah 4: Test Akses

Buka browser dan akses:

```
http://103.248.199.170:8080/eraportmhs
# Ganti dengan IP/domain Anda
```

---

### ⚡ Langkah 5: Verifikasi Security

1. **Test Security Headers:**
   - Buka: https://securityheaders.com
   - Masukkan URL aplikasi
   - Cek score (harus A atau B)

2. **Test File Protection:**
   - Coba akses: `http://IP:PORT/eraportmhs/.env`
   - Harus muncul: **403 Forbidden**

3. **Test Folder Protection:**
   - Coba akses: `http://IP:PORT/eraportmhs/storage/`
   - Harus muncul: **403 Forbidden**

---

## ✅ Checklist Cepat

- [ ] Script `setup_apache_production.bat` sudah dijalankan
- [ ] `.env` sudah di-set ke `APP_ENV=production` dan `APP_DEBUG=false`
- [ ] `httpd.conf` sudah dikonfigurasi
- [ ] Apache sudah di-restart
- [ ] Aplikasi bisa diakses dari browser
- [ ] Security headers terverifikasi
- [ ] File protection terverifikasi

---

## 📚 Dokumentasi Lengkap

Untuk setup lebih detail, lihat:
- **`APACHE_PRODUCTION_SETUP.md`** - Dokumentasi lengkap
- **`httpd-eraport-production.conf.example`** - Contoh konfigurasi virtual host

---

## ⚠️ Troubleshooting Cepat

### Error 403 Forbidden
- Cek `AllowOverride All` di `httpd.conf`
- Cek permissions folder

### Error 500 Internal Server Error
- Cek error log: `C:\xampp\apache\logs\error.log`
- Cek Laravel log: `storage\logs\laravel.log`
- Set `APP_DEBUG=true` sementara untuk detail error

### CSS/JS tidak dimuat
- Cek `APP_URL` di `.env` sudah benar
- Clear cache: `php artisan config:clear`
- Cek path asset di browser (F12 → Network)

---

## 🔒 Security Tips

1. **Gunakan HTTPS** jika memungkinkan
2. **Ganti password database** default
3. **Backup database** secara berkala
4. **Monitor error log** secara rutin
5. **Update dependencies** secara berkala

---

**Selamat! Aplikasi Anda sudah siap untuk production! 🎉**

