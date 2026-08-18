Semua file untuk migrasi ke komputer lain sudah dibuat. Ringkasan:
File yang dibuat untuk migrasi
1. Dokumentasi utama
MIGRASI_KE_KOMPUTER_LAIN.md — baca ini dulu
Panduan migrasi ke komputer lain
4 fase: Persiapan, Setup, Konfigurasi Server, Testing
Konfigurasi server lokal untuk akses dari jaringan
Troubleshooting
Template konfigurasi
CHECKLIST_MIGRASI.md — checklist step-by-step
Checklist untuk setiap fase migrasi
Pastikan tidak ada langkah terlewat
Checklist testing
Rollback plan
README_MIGRASI.md — quick start guide
Quick start 3 langkah
Ringkasan file
Troubleshooting cepat
Konfigurasi server lokal
2. Script otomatis
setup_komputer_baru.php — script setup otomatis
Cara penggunaan:
php setup_komputer_baru.php
Fungsi:
Deteksi IP komputer otomatis
Setup konfigurasi .env secara interaktif
Update APP_URL, DB_HOST, DB_DATABASE, dll
Generate application key
Install dependencies dengan Composer
Clear dan rebuild cache
Test koneksi database
Quick start (3 langkah)
1. Backup di komputer lama
# Backup databasemysqldump -u root -p raport_mhs > backup_raport_mhs.sql# Backup file aplikasi (zip folder eraportmhs)
2. Setup di komputer baru
# 1. Copy folder aplikasi ke web server# 2. Import databasemysql -u root -p raport_mhs < backup_raport_mhs.sql# 3. Jalankan script setupphp setup_komputer_baru.php
3. Test aplikasi
Buka browser: http://localhost/eraportmhs
Konfigurasi server lokal
Untuk akses dari komputer lain di jaringan lokal
Cari IP komputer:
   # Windows   ipconfig      # Linux/Mac   ifconfig
Jalankan script setup:
   php setup_komputer_baru.php
Pilih opsi 2 untuk akses dari jaringan lokal
Update Apache (jika diperlukan):
   # Di httpd.conf, ganti:   Listen 127.0.0.1:80   # Menjadi:   Listen 0.0.0.0:80
Test dari komputer lain:
   http://192.168.1.100/eraportmhs
Ringkasan file
File	Tujuan	Kapan Digunakan
MIGRASI_KE_KOMPUTER_LAIN.md	Panduan lengkap migrasi	Saat melakukan migrasi
CHECKLIST_MIGRASI.md	Checklist step-by-step	Sebagai panduan saat migrasi
README_MIGRASI.md	Quick start guide	Overview cepat
setup_komputer_baru.php	Script setup otomatis	Setup di komputer baru
Fitur script setup_komputer_baru.php
Deteksi IP otomatis
Setup interaktif:
Pilih APP_URL (localhost/jaringan/custom)
Pilih DB_HOST (localhost/jaringan/custom)
Input database credentials
Update otomatis:
Update file .env
Generate application key
Install dependencies
Clear dan rebuild cache
Test koneksi:
Test koneksi database
Verifikasi konfigurasi
Catatan penting
Backup database dan file aplikasi sebelum migrasi
Pastikan komputer baru memenuhi persyaratan (PHP, MySQL, Apache)
Import database sebelum menjalankan script setup
Gunakan script setup_komputer_baru.php untuk setup otomatis
Test aplikasi setelah migrasi
Semua file siap digunakan. Aplikasi dapat dipindahkan ke komputer lain dan dikoneksikan dengan server alamat lokal dengan mengikuti panduan yang tersedia.