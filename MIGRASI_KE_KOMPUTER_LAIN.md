# 📦 Panduan Migrasi E-Rapor ke Komputer Lain

Panduan lengkap untuk memindahkan aplikasi E-Rapor SMK Multistudi High School Batam ke komputer/server lain dan mengkoneksikannya dengan server alamat lokal.

---

## 📋 PERSYARATAN KOMPUTER BARU

Sebelum memulai migrasi, pastikan komputer baru memiliki:

- [ ] **PHP >= 7.4** atau PHP 8.x
- [ ] **MySQL/MariaDB** >= 5.7
- [ ] **Apache/Nginx** dengan mod_rewrite enabled
- [ ] **Composer** terinstall
- [ ] **Extension PHP:**
  - [ ] pdo_mysql
  - [ ] mbstring
  - [ ] xml
  - [ ] openssl
  - [ ] json
  - [ ] fileinfo
  - [ ] gd (untuk image processing)
- [ ] **Akses ke server database** (jika database di server terpisah)

---

## 🚀 LANGKAH-LANGKAH MIGRASI

### FASE 1: Persiapan di Komputer Lama

#### 1.1 Backup Database

```bash
# Export database ke file SQL
mysqldump -u username -p raport_mhs > backup_raport_mhs.sql

# Atau menggunakan phpMyAdmin:
# 1. Buka phpMyAdmin
# 2. Pilih database "raport_mhs"
# 3. Klik "Export"
# 4. Pilih "Quick" atau "Custom"
# 5. Klik "Go" untuk download
```

**File yang dihasilkan:** `backup_raport_mhs.sql`

---

#### 1.2 Backup File Aplikasi

**File/Folder yang HARUS di-backup:**

- [ ] **Semua file aplikasi** (folder eraportmhs)
- [ ] **File `.env`** (penting untuk konfigurasi)
- [ ] **Folder `storage`** (jika ada file upload)
- [ ] **Folder `public/images`** (jika ada gambar)
- [ ] **File SQL backup** (dari langkah 1.1)

**Cara backup:**

**Opsi A: Copy folder lengkap**
```bash
# Windows
xcopy /E /I C:\xampp\htdocs\eraportmhs D:\backup\eraportmhs

# Linux/Mac
cp -r /path/to/eraportmhs /path/to/backup/eraportmhs
```

**Opsi B: Zip folder**
```bash
# Windows (gunakan WinRAR/7-Zip)
# Klik kanan folder eraportmhs > Send to > Compressed folder

# Linux/Mac
zip -r eraportmhs_backup.zip eraportmhs/
```

---

#### 1.3 Catat Konfigurasi Saat Ini

Catat informasi berikut dari file `.env`:

```env
APP_URL=http://IP_LAMA/eraportmhs
DB_HOST=IP_DATABASE_LAMA
DB_PORT=3306
DB_DATABASE=raport_mhs
DB_USERNAME=username_lama
DB_PASSWORD=password_lama
```

**Simpan informasi ini untuk referensi!**

---

### FASE 2: Setup di Komputer Baru

#### 2.1 Install XAMPP/WAMP/LAMP

**Untuk Windows:**
- Download dan install XAMPP dari https://www.apachefriends.org/
- Pastikan Apache dan MySQL berjalan

**Untuk Linux:**
```bash
# Ubuntu/Debian
sudo apt-get update
sudo apt-get install apache2 mysql-server php php-mysql php-mbstring php-xml php-curl

# CentOS/RHEL
sudo yum install httpd mysql-server php php-mysql php-mbstring php-xml php-curl
```

**Untuk Mac:**
- Install XAMPP atau gunakan Homebrew:
```bash
brew install php mysql apache2
```

---

#### 2.2 Copy File Aplikasi

**Cara 1: Copy folder lengkap**
```bash
# Windows
xcopy /E /I D:\backup\eraportmhs C:\xampp\htdocs\eraportmhs

# Linux/Mac
cp -r /path/to/backup/eraportmhs /var/www/html/eraportmhs
# atau
cp -r /path/to/backup/eraportmhs /opt/lampp/htdocs/eraportmhs
```

**Cara 2: Extract dari ZIP**
- Extract file `eraportmhs_backup.zip` ke folder web server
- Pastikan struktur folder tetap sama

**Lokasi folder web server:**
- **XAMPP Windows:** `C:\xampp\htdocs\`
- **XAMPP Linux/Mac:** `/opt/lampp/htdocs/`
- **Apache Ubuntu:** `/var/www/html/`
- **Apache CentOS:** `/var/www/html/`

---

#### 2.3 Setup Database

**Langkah 1: Buat Database Baru**

```sql
-- Buka phpMyAdmin atau MySQL command line
CREATE DATABASE raport_mhs CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
```

**Langkah 2: Import Database**

**Opsi A: Menggunakan phpMyAdmin**
1. Buka phpMyAdmin
2. Pilih database "raport_mhs"
3. Klik tab "Import"
4. Pilih file `backup_raport_mhs.sql`
5. Klik "Go"

**Opsi B: Menggunakan Command Line**
```bash
mysql -u root -p raport_mhs < backup_raport_mhs.sql
```

**Langkah 3: Import Migration Tambahan (Jika ada)**

```bash
# Import tabel tambahan
mysql -u root -p raport_mhs < create_tb_guru_mapel_kelas.sql
mysql -u root -p raport_mhs < create_tb_riwayat_kelas_semester.sql
mysql -u root -p raport_mhs < add_kelas_semester_to_tb_ekskul_absensi.sql
mysql -u root -p raport_mhs < add_id_mapel_to_tb_walas.sql
```

---

#### 2.4 Konfigurasi File `.env`

**Langkah 1: Buat/Copy File `.env`**

```bash
# Jika file .env tidak ada, copy dari .env.example
cp .env.example .env

# Atau edit file .env yang sudah ada
```

**Langkah 2: Update Konfigurasi**

Buka file `.env` dan sesuaikan dengan komputer baru:

```env
# ⚠️ GANTI INI dengan IP/URL komputer baru
APP_URL=http://IP_BARU/eraportmhs
# Contoh:
# APP_URL=http://192.168.1.100/eraportmhs
# APP_URL=http://localhost/eraportmhs

# ⚠️ GANTI INI dengan konfigurasi database baru
DB_CONNECTION=mysql
DB_HOST=localhost
# Jika database di server lain, gunakan IP server:
# DB_HOST=192.168.1.50

DB_PORT=3306
DB_DATABASE=raport_mhs
DB_USERNAME=root
DB_PASSWORD=

# Konfigurasi lainnya (biasanya tidak perlu diubah)
APP_NAME="E-Rapor SMK Multistudi High School Batam"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
```

**Langkah 3: Generate Application Key**

```bash
cd C:\xampp\htdocs\eraportmhs
php artisan key:generate
```

---

#### 2.5 Install Dependencies

```bash
# Masuk ke folder aplikasi
cd C:\xampp\htdocs\eraportmhs

# Install dependencies dengan Composer
composer install

# Jika ada error, coba:
composer install --no-scripts
composer dump-autoload
```

---

#### 2.6 Set Permissions (Linux/Mac)

```bash
# Set permissions untuk folder storage dan bootstrap/cache
chmod -R 755 storage
chmod -R 755 bootstrap/cache
chmod -R 775 storage
chmod -R 775 bootstrap/cache

# Set ownership (ganti www-data dengan user web server Anda)
sudo chown -R www-data:www-data storage bootstrap/cache
```

**Windows:** Biasanya tidak perlu set permissions.

---

#### 2.7 Clear dan Rebuild Cache

```bash
# Clear cache
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear

# Rebuild cache
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

### FASE 3: Konfigurasi Server Lokal

#### 3.1 Konfigurasi Apache

**Edit file `httpd.conf` (XAMPP):**

**Windows:** `C:\xampp\apache\conf\httpd.conf`  
**Linux/Mac:** `/opt/lampp/etc/httpd.conf`

**Pastikan mod_rewrite enabled:**
```apache
LoadModule rewrite_module modules/mod_rewrite.so
```

**Pastikan AllowOverride All:**
```apache
<Directory "C:/xampp/htdocs">
    Options Indexes FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>
```

**Restart Apache setelah perubahan!**

---

#### 3.2 Konfigurasi Virtual Host (Opsional)

Jika ingin menggunakan domain lokal (contoh: `eraport.local`):

**Edit file `C:\Windows\System32\drivers\etc\hosts` (Windows):**
```
127.0.0.1    eraport.local
```

**Edit file `/etc/hosts` (Linux/Mac):**
```
127.0.0.1    eraport.local
```

**Edit file `httpd-vhosts.conf` (XAMPP):**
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

---

#### 3.3 Konfigurasi Firewall (Jika diperlukan)

**Windows:**
1. Buka Windows Firewall
2. Advanced Settings
3. Inbound Rules > New Rule
4. Port > TCP > 80 (HTTP) dan 443 (HTTPS)
5. Allow connection

**Linux:**
```bash
# Ubuntu/Debian (UFW)
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp

# CentOS/RHEL (firewalld)
sudo firewall-cmd --permanent --add-service=http
sudo firewall-cmd --permanent --add-service=https
sudo firewall-cmd --reload
```

---

### FASE 4: Testing

#### 4.1 Test Koneksi Database

```bash
php artisan tinker
>>> DB::connection()->getPdo();
# Jika berhasil, akan menampilkan informasi PDO
```

---

#### 4.2 Test Aplikasi

1. **Buka browser**
2. **Akses aplikasi:**
   - `http://localhost/eraportmhs`
   - `http://192.168.1.100/eraportmhs` (IP komputer)
   - `http://eraport.local` (jika menggunakan virtual host)

3. **Test fitur:**
   - [ ] Halaman login muncul
   - [ ] Login dengan berbagai role (admin, guru, siswa)
   - [ ] Dashboard berfungsi
   - [ ] Input Nilai berfungsi
   - [ ] Data Nilai berfungsi
   - [ ] Cetak Raport berfungsi

---

## 🔧 KONFIGURASI SERVER LOKAL

### Konfigurasi untuk Akses dari Komputer Lain di Jaringan Lokal

#### 1. Cari IP Address Komputer

**Windows:**
```bash
ipconfig
# Lihat IPv4 Address (contoh: 192.168.1.100)
```

**Linux/Mac:**
```bash
ifconfig
# atau
ip addr show
```

#### 2. Update File `.env`

```env
# Gunakan IP komputer, bukan localhost
APP_URL=http://192.168.1.100/eraportmhs
```

#### 3. Update Konfigurasi Apache

**Edit `httpd.conf`:**
```apache
# Ganti
Listen 127.0.0.1:80
# Menjadi
Listen 0.0.0.0:80
# atau
Listen 80
```

#### 4. Test dari Komputer Lain

Dari komputer lain di jaringan yang sama:
```
http://192.168.1.100/eraportmhs
```

---

## 🐛 TROUBLESHOOTING

### Error: "Database connection failed"

**Solusi:**
1. Pastikan MySQL berjalan
2. Cek kredensial di file `.env`
3. Test koneksi:
   ```bash
   mysql -u root -p
   ```
4. Pastikan database sudah di-import

---

### Error: "APP_KEY not set"

**Solusi:**
```bash
php artisan key:generate
php artisan config:clear
php artisan config:cache
```

---

### Error: "Permission denied" (Linux/Mac)

**Solusi:**
```bash
sudo chmod -R 755 storage bootstrap/cache
sudo chown -R www-data:www-data storage bootstrap/cache
```

---

### Error: "404 Not Found"

**Solusi:**
1. Pastikan mod_rewrite enabled
2. Pastikan file `.htaccess` ada di folder `public`
3. Pastikan `AllowOverride All` di konfigurasi Apache
4. Restart Apache

---

### CSS/JS tidak muncul

**Solusi:**
1. Pastikan `APP_URL` di `.env` sudah benar
2. Clear cache:
   ```bash
   php artisan config:clear
   php artisan view:clear
   ```
3. Hard refresh browser (Ctrl+F5)

---

### Tidak bisa akses dari komputer lain

**Solusi:**
1. Pastikan firewall mengizinkan port 80
2. Pastikan `APP_URL` menggunakan IP, bukan localhost
3. Pastikan Apache listen di `0.0.0.0:80`, bukan `127.0.0.1:80`
4. Test dengan `ping` dari komputer lain:
   ```bash
   ping 192.168.1.100
   ```

---

## ✅ CHECKLIST MIGRASI

Gunakan checklist di file `CHECKLIST_MIGRASI.md` untuk memastikan semua langkah sudah dilakukan.

---

## 📞 BANTUAN

Jika mengalami masalah:
1. Cek error log di `storage/logs/laravel.log`
2. Cek error log Apache di `C:\xampp\apache\logs\error.log`
3. Pastikan semua persyaratan sudah terpenuhi
4. Hubungi administrator sistem

---

**Versi:** 1.0  
**Terakhir diupdate:** $(date)

