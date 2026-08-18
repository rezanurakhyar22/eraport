<?php
/**
 * Konfigurasi IP/URL untuk E-Rapor SMK Multistudi High School Batam
 * 
 * ⚠️ PENTING: File ini digunakan sebagai referensi
 * Konfigurasi sebenarnya ada di file .env
 * 
 * Jika IP/URL berubah, update file .env, bukan file ini
 */

return [
    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | ⚠️ GANTI INI di file .env saat IP/URL berubah
    | 
    | Lokasi: .env
    | Baris: APP_URL=
    |
    | Contoh:
    |   APP_URL=http://192.168.1.100/eraportmhs
    |   APP_URL=https://domain.com/eraportmhs
    |   APP_URL=http://localhost/eraportmhs
    |
    */
    'app_url' => env('APP_URL', 'http://localhost/eraportmhs'),

    /*
    |--------------------------------------------------------------------------
    | Database Host
    |--------------------------------------------------------------------------
    |
    | ⚠️ GANTI INI di file .env jika database menggunakan IP
    | 
    | Lokasi: .env
    | Baris: DB_HOST=
    |
    | Contoh:
    |   DB_HOST=localhost
    |   DB_HOST=127.0.0.1
    |   DB_HOST=192.168.1.100
    |
    */
    'db_host' => env('DB_HOST', 'localhost'),

    /*
    |--------------------------------------------------------------------------
    | Session Domain
    |--------------------------------------------------------------------------
    |
    | ⚠️ GANTI INI di file .env jika menggunakan cookie domain khusus
    | 
    | Lokasi: .env
    | Baris: SESSION_DOMAIN=
    |
    | Biasanya tidak perlu diubah (menggunakan default)
    |
    */
    'session_domain' => env('SESSION_DOMAIN', null),

    /*
    |--------------------------------------------------------------------------
    | Cara Update IP/URL
    |--------------------------------------------------------------------------
    |
    | 1. Edit file .env di root folder aplikasi
    | 2. Update baris APP_URL dengan URL/IP baru
    | 3. Update baris DB_HOST jika diperlukan
    | 4. Simpan file
    | 5. Jalankan: php artisan config:clear
    | 6. Jalankan: php artisan config:cache
    |
    | Atau gunakan script otomatis:
    |   php update_ip.php
    |
    */
];

