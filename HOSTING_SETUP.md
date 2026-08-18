# Panduan Setup Hosting untuk E-Rapor SMK Multistudi High School Batam

## Persyaratan Server

- PHP >= 7.4 atau PHP 8.x
- MySQL >= 5.7 atau MariaDB >= 10.2
- Apache dengan mod_rewrite enabled
- Composer (untuk install dependencies)
- Extension PHP: pdo_mysql, mbstring, xml, openssl, json, fileinfo

## Konfigurasi untuk Berbagai Skenario Hosting

### 1. Hosting di Root Domain (contoh: https://eraport.domain.com)

**Langkah-langkah:**

1. Upload semua file aplikasi ke root domain
2. Pastikan document root mengarah ke folder `public`
3. Atau gunakan file `.htaccess.root`:
   ```bash
   cp .htaccess.root .htaccess
   ```

4. Konfigurasi file `.env`:
   ```env
   APP_URL=https://eraport.domain.com
   ```

5. Set permissions:
   ```bash
   chmod -R 755 storage bootstrap/cache
   chmod -R 775 storage bootstrap/cache
   ```

### 2. Hosting di Subfolder (contoh: https://domain.com/eraportmhs)

**Langkah-langkah:**

1. Upload semua file aplikasi ke subfolder (misalnya: `public_html/eraportmhs/`)
2. Gunakan file `.htaccess.subfolder`:
   ```bash
   cp .htaccess.subfolder .htaccess
   ```
   
3. Edit file `.htaccess` dan ganti `eraportmhs` dengan nama folder aplikasi Anda

4. Konfigurasi file `.env`:
   ```env
   APP_URL=https://domain.com/eraportmhs
   ```

5. Edit file `config/app.php` (jika diperlukan):
   ```php
   'url' => env('APP_URL', 'https://domain.com/eraportmhs'),
   ```

### 3. Hosting di Subdomain (contoh: https://eraport.domain.com)

**Langkah-langkah:**

1. Upload semua file aplikasi ke folder subdomain
2. Pastikan document root mengarah ke folder `public`
3. Gunakan file `.htaccess.root`:
   ```bash
   cp .htaccess.root .htaccess
   ```

4. Konfigurasi file `.env`:
   ```env
   APP_URL=https://eraport.domain.com
   ```

## Setup Database

1. Buat database MySQL di hosting
2. Import file SQL:
   ```bash
   mysql -u username -p database_name < raport_mhs.sql
   ```

3. Jalankan migration tambahan (jika ada):
   ```bash
   mysql -u username -p database_name < create_tb_guru_mapel_kelas.sql
   mysql -u username -p database_name < create_tb_riwayat_kelas_semester.sql
   mysql -u username -p database_name < add_kelas_semester_to_tb_ekskul_absensi.sql
   ```

4. Konfigurasi file `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=nama_database
   DB_USERNAME=username_database
   DB_PASSWORD=password_database
   ```

## Setup Aplikasi

1. Install dependencies:
   ```bash
   composer install --optimize-autoloader --no-dev
   ```

2. Generate application key:
   ```bash
   php artisan key:generate
   ```

3. Clear cache:
   ```bash
   php artisan config:clear
   php artisan cache:clear
   php artisan route:clear
   php artisan view:clear
   ```

4. Optimize untuk production:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

## Konfigurasi File .env

Buat file `.env` dari template (jika belum ada) dan sesuaikan:

```env
APP_NAME="E-Rapor SMK Multistudi High School Batam"
APP_ENV=production
APP_KEY=base64:YOUR_APP_KEY_HERE
APP_DEBUG=false
APP_URL=https://domain.com/eraportmhs

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=username_database
DB_PASSWORD=password_database

SESSION_DRIVER=file
SESSION_LIFETIME=120
```

## Troubleshooting

### Error 500 Internal Server Error
- Pastikan file `.htaccess` sudah benar
- Pastikan permissions folder `storage` dan `bootstrap/cache` sudah benar
- Cek error log di hosting

### Error 404 Not Found
- Pastikan mod_rewrite sudah enabled di Apache
- Pastikan file `.htaccess` sudah ada di folder `public`
- Pastikan document root mengarah ke folder `public` (untuk root domain)

### Error Database Connection
- Pastikan kredensial database di file `.env` sudah benar
- Pastikan database sudah dibuat dan di-import
- Pastikan user database memiliki akses yang cukup

### CSS/JS tidak muncul
- Pastikan `APP_URL` di file `.env` sudah benar
- Clear cache: `php artisan config:clear`
- Pastikan folder `public` bisa diakses

## Kontak Support

Jika mengalami masalah, hubungi administrator sistem.

