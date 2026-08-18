@echo off
REM ============================================
REM Script Setup Apache Production
REM E-Rapor SMK Multistudi High School Batam
REM ============================================
REM
REM Script ini akan:
REM 1. Backup file konfigurasi
REM 2. Optimize Laravel untuk production
REM 3. Clear dan cache config
REM 4. Verifikasi konfigurasi
REM ============================================

echo.
echo ============================================
echo   Setup Apache Production
echo   E-Rapor SMK Multistudi High School Batam
echo ============================================
echo.

REM Cek apakah di folder yang benar
if not exist "artisan" (
    echo ERROR: File artisan tidak ditemukan!
    echo Pastikan script ini dijalankan di folder root aplikasi Laravel.
    pause
    exit /b 1
)

echo [1/6] Backup file konfigurasi...
if exist ".env" (
    if not exist ".env.backup" (
        copy ".env" ".env.backup" >nul
        echo   ✓ .env di-backup ke .env.backup
    ) else (
        echo   - .env.backup sudah ada, skip backup
    )
) else (
    echo   ⚠ .env tidak ditemukan!
)

if exist "public\.htaccess" (
    if not exist "public\.htaccess.backup" (
        copy "public\.htaccess" "public\.htaccess.backup" >nul
        echo   ✓ public\.htaccess di-backup ke public\.htaccess.backup
    ) else (
        echo   - public\.htaccess.backup sudah ada, skip backup
    )
)
echo.

echo [2/6] Cek konfigurasi .env...
if exist ".env" (
    findstr /C:"APP_ENV=production" ".env" >nul
    if errorlevel 1 (
        echo   ⚠ APP_ENV belum di-set ke production
        echo   ⚠ Edit file .env dan set: APP_ENV=production
    ) else (
        echo   ✓ APP_ENV=production
    )
    
    findstr /C:"APP_DEBUG=false" ".env" >nul
    if errorlevel 1 (
        echo   ⚠ APP_DEBUG belum di-set ke false
        echo   ⚠ Edit file .env dan set: APP_DEBUG=false
    ) else (
        echo   ✓ APP_DEBUG=false
    )
) else (
    echo   ⚠ File .env tidak ditemukan!
    echo   ⚠ Buat file .env dari .env.example
)
echo.

echo [3/6] Generate application key...
php artisan key:generate --force
if errorlevel 1 (
    echo   ⚠ Gagal generate application key
) else (
    echo   ✓ Application key sudah di-generate
)
echo.

echo [4/6] Clear cache...
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
echo   ✓ Cache sudah di-clear
echo.

echo [5/6] Optimize untuk production...
php artisan config:cache
if errorlevel 1 (
    echo   ⚠ Gagal cache config
) else (
    echo   ✓ Config cached
)

php artisan route:cache
if errorlevel 1 (
    echo   ⚠ Gagal cache route
) else (
    echo   ✓ Route cached
)

php artisan view:cache
if errorlevel 1 (
    echo   ⚠ Gagal cache view
) else (
    echo   ✓ View cached
)
echo.

echo [6/6] Verifikasi...
echo   Cek konfigurasi Apache:
echo   - Lokasi: C:\xampp\apache\conf\httpd.conf
echo   - Pastikan mod_rewrite aktif
echo   - Pastikan AllowOverride All
echo   - Pastikan ServerSignature Off
echo.

echo ============================================
echo   Setup selesai!
echo ============================================
echo.
echo CATATAN PENTING:
echo 1. Pastikan Apache sudah di-restart setelah edit httpd.conf
echo 2. Pastikan APP_ENV=production di .env
echo 3. Pastikan APP_DEBUG=false di .env
echo 4. Pastikan APP_URL sudah benar di .env
echo 5. Test akses aplikasi dari browser
echo 6. Cek security headers di: https://securityheaders.com
echo.
echo Dokumentasi lengkap: APACHE_PRODUCTION_SETUP.md
echo.

pause

