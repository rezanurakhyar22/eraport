@echo off
REM ============================================
REM Script untuk mengecek mod_rewrite aktif atau tidak
REM ============================================

set HTTPD_CONF=C:\xampp\apache\conf\httpd.conf

echo.
echo ============================================
echo   Cek Status mod_rewrite Apache
echo ============================================
echo.

REM Cek apakah file httpd.conf ada
if not exist "%HTTPD_CONF%" (
    echo ERROR: File httpd.conf tidak ditemukan!
    echo Lokasi yang dicari: %HTTPD_CONF%
    pause
    exit /b 1
)

echo [1] Cek di file httpd.conf...
echo.

REM Cek apakah mod_rewrite di-load
findstr /C:"LoadModule rewrite_module" "%HTTPD_CONF%" >nul
if errorlevel 1 (
    echo   ❌ mod_rewrite TIDAK ditemukan di httpd.conf
    echo   Status: TIDAK AKTIF
) else (
    echo   ✓ mod_rewrite ditemukan di httpd.conf
    echo   Baris yang ditemukan:
    findstr /C:"LoadModule rewrite_module" "%HTTPD_CONF%"
    
    REM Cek apakah di-comment atau tidak
    findstr /C:"#LoadModule rewrite_module" "%HTTPD_CONF%" >nul
    if not errorlevel 1 (
        echo   ⚠ mod_rewrite DI-COMMENT (tidak aktif)
        echo   Status: TIDAK AKTIF
    ) else (
        echo   ✓ mod_rewrite TIDAK di-comment
        echo   Status: AKTIF (di file config)
    )
)

echo.
echo [2] Cek apakah Apache running...
echo.

REM Cek apakah Apache service running
sc query Apache2.4 | findstr "RUNNING" >nul
if errorlevel 1 (
    echo   ⚠ Apache service tidak running atau tidak terdeteksi
    echo   Cek manual dari XAMPP Control Panel
) else (
    echo   ✓ Apache service running
)

echo.
echo [3] Test mod_rewrite via PHP...
echo.

REM Buat file test sementara
echo ^<?php if (function_exists('apache_get_modules')) { if (in_array('mod_rewrite', apache_get_modules())) { echo 'mod_rewrite AKTIF'; } else { echo 'mod_rewrite TIDAK AKTIF'; } } else { echo 'Tidak bisa cek (apache_get_modules tidak tersedia)'; } ?^> > test_mod_rewrite.php

echo   File test dibuat: test_mod_rewrite.php
echo   Akses via browser: http://localhost/test_mod_rewrite.php
echo   (Hapus file ini setelah selesai)
echo.

echo ============================================
echo   Ringkasan
echo ============================================
echo.
echo Untuk memastikan mod_rewrite aktif:
echo 1. Cek file httpd.conf (sudah dicek di atas)
echo 2. Pastikan tidak ada tanda # di depan LoadModule rewrite_module
echo 3. Restart Apache jika ada perubahan
echo 4. Test via browser dengan file test_mod_rewrite.php
echo.
echo Lokasi file httpd.conf: %HTTPD_CONF%
echo.

pause

