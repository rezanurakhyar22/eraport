@echo off
REM ============================================
REM Script untuk Fix Logo Cache
REM E-Rapor SMK Multistudi High School Batam
REM ============================================

echo.
echo ============================================
echo   Fix Logo Cache
echo   E-Rapor SMK Multistudi High School Batam
echo ============================================
echo.

REM ============================================
REM 1. CLEAR LARAVEL CACHE
REM ============================================
echo [1] Clear Laravel Cache...
echo.

if exist "artisan" (
    echo   Menjalankan php artisan optimize:clear...
    php artisan optimize:clear
    if errorlevel 1 (
        echo   ⚠ Gagal menjalankan artisan command
        echo   ⚠ Pastikan Anda berada di direktori project Laravel
    ) else (
        echo   ✓ Laravel cache sudah di-clear
    )
) else (
    echo   ⚠ File artisan tidak ditemukan
    echo   ⚠ Pastikan Anda berada di direktori project Laravel
)
echo.

REM ============================================
REM 2. CEK FILE LOGO
REM ============================================
echo [2] Cek File Logo...
echo.

if exist "public\images\mhs-logo.png" (
    echo   ✓ File logo ditemukan: public\images\mhs-logo.png
    for %%A in ("public\images\mhs-logo.png") do (
        echo   Ukuran: %%~zA bytes
        echo   Tanggal Modifikasi: %%~tA
    )
) else (
    echo   ❌ File logo TIDAK ditemukan: public\images\mhs-logo.png
)
echo.

REM ============================================
REM 3. REKOMENDASI
REM ============================================
echo [3] Rekomendasi...
echo.

echo   Untuk mengatasi masalah logo tidak berubah:
echo.
echo   1. ✅ Query string versi sudah ditambahkan ke logo di view
echo      - resources/views/login.blade.php
echo      - resources/views/navbar.blade.php
echo      - URL logo: /images/mhs-logo.png?v=2.0
echo.
echo   2. ⚠ CLEAR BROWSER CACHE:
echo      - Tekan Ctrl + Shift + Delete
echo      - Pilih "Cached images and files"
echo      - Pilih "All time"
echo      - Klik "Clear data"
echo.
echo   3. ⚠ HARD REFRESH BROWSER:
echo      - Tekan Ctrl + Shift + R (Windows/Linux)
echo      - Tekan Ctrl + F5 (Windows/Linux)
echo      - Atau Cmd + Shift + R (Mac)
echo.
echo   4. ✅ Jika masih tidak berubah, update versi di view:
echo      - Ubah ?v=2.0 menjadi ?v=3.0
echo      - Di file: resources/views/login.blade.php
echo      - Di file: resources/views/navbar.blade.php
echo.
echo   5. ✅ Test di Incognito/Private Mode:
echo      - Buka browser incognito
echo      - Akses aplikasi
echo      - Cek apakah logo baru muncul
echo.

echo ============================================
echo   Troubleshooting Selesai
echo ============================================
echo.

pause

