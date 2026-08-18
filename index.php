<?php
/**
 * Entry point untuk aplikasi Laravel
 * File ini digunakan sebagai fallback jika .htaccess tidak berfungsi
 * 
 * Untuk hosting, pastikan:
 * 1. Document root mengarah ke folder "public"
 * 2. Atau gunakan .htaccess untuk redirect ke folder "public"
 */

// Redirect ke folder public
$publicPath = __DIR__ . '/public/index.php';

if (file_exists($publicPath)) {
    require $publicPath;
} else {
    die('Error: File public/index.php tidak ditemukan. Pastikan struktur folder Laravel sudah benar.');
}

