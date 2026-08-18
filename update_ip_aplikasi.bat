@echo off
REM ============================================
REM Script untuk Update IP Aplikasi E-Rapor
REM ============================================

echo.
echo ============================================
echo   Update IP Aplikasi E-Rapor
echo   E-Rapor SMK Multistudi High School Batam
echo ============================================
echo.

REM ============================================
REM 1. INPUT IP BARU
REM ============================================
echo [1] Masukkan IP Baru untuk Aplikasi
echo.
echo   Contoh: 192.168.1.100 atau 103.248.199.170
echo.
set /p IP_BARU="   IP Baru: "

if "%IP_BARU%"=="" (
    echo   ❌ IP tidak boleh kosong!
    goto :end
)

echo.
echo   IP Baru: %IP_BARU%
echo.

REM ============================================
REM 2. INPUT PORT
REM ============================================
echo [2] Masukkan Port yang Digunakan
echo.
echo   Contoh: 8080 atau 8000
echo.
set /p PORT="   Port (default: 8080): "

if "%PORT%"=="" (
    set PORT=8080
)

echo.
echo   Port: %PORT%
echo.

REM ============================================
REM 3. UPDATE .ENV
REM ============================================
echo [3] Update File .env...
echo.

set ENV_FILE=C:\xampp\htdocs\eraportmhs\.env

if not exist "%ENV_FILE%" (
    echo   ❌ File .env tidak ditemukan!
    echo   ⚠ Lokasi yang dicari: %ENV_FILE%
    goto :end
)

REM Backup .env
copy "%ENV_FILE%" "%ENV_FILE%.backup_%date:~-4,4%%date:~-7,2%%date:~-10,2%_%time:~0,2%%time:~3,2%%time:~6,2%" >nul 2>&1
echo   ✓ Backup .env sudah dibuat

REM Update APP_URL
powershell -Command "(Get-Content '%ENV_FILE%') -replace 'APP_URL=http://[^/]+', 'APP_URL=http://%IP_BARU%:%PORT%' | Set-Content '%ENV_FILE%'"
echo   ✓ APP_URL sudah diupdate menjadi: http://%IP_BARU%:%PORT%
echo.

REM ============================================
REM 4. UPDATE VIRTUAL HOST
REM ============================================
echo [4] Update Virtual Host...
echo.

set HTTPD_VHOSTS=C:\xampp\apache\conf\extra\httpd-vhosts.conf

if not exist "%HTTPD_VHOSTS%" (
    echo   ⚠ File httpd-vhosts.conf tidak ditemukan
    echo   ⚠ Lokasi yang dicari: %HTTPD_VHOSTS%
    echo   ⚠ Silakan update virtual host secara manual
) else (
    REM Backup httpd-vhosts.conf
    copy "%HTTPD_VHOSTS%" "%HTTPD_VHOSTS%.backup_%date:~-4,4%%date:~-7,2%%date:~-10,2%_%time:~0,2%%time:~3,2%%time:~6,2%" >nul 2>&1
    echo   ✓ Backup httpd-vhosts.conf sudah dibuat
    
    REM Update ServerAlias untuk IP publik
    powershell -Command "(Get-Content '%HTTPD_VHOSTS%') -replace 'ServerAlias 103\.248\.199\.170', 'ServerAlias %IP_BARU%' | Set-Content '%HTTPD_VHOSTS%'"
    echo   ✓ ServerAlias untuk IP publik sudah diupdate menjadi: %IP_BARU%
    
    REM Update ServerAlias untuk IP lokal (jika ada)
    echo.
    echo   ⚠ Apakah Anda ingin update IP lokal WiFi juga? (Y/N)
    set /p UPDATE_IP_LOKAL=
    
    if /i "%UPDATE_IP_LOKAL%"=="Y" (
        echo.
        echo   Masukkan IP Lokal WiFi Anda:
        set /p IP_LOKAL="   IP Lokal: "
        
        if not "%IP_LOKAL%"=="" (
            powershell -Command "(Get-Content '%HTTPD_VHOSTS%') -replace 'ServerAlias 192\.168\.\d+\.\d+', 'ServerAlias %IP_LOKAL%' | Set-Content '%HTTPD_VHOSTS%'"
            echo   ✓ ServerAlias untuk IP lokal sudah diupdate menjadi: %IP_LOKAL%
        )
    )
)
echo.

REM ============================================
REM 5. CLEAR CACHE
REM ============================================
echo [5] Clear Laravel Cache...
echo.

cd /d C:\xampp\htdocs\eraportmhs

php artisan config:clear >nul 2>&1
if errorlevel 1 (
    echo   ⚠ Gagal clear config cache
) else (
    echo   ✓ Config cache sudah di-clear
)

php artisan cache:clear >nul 2>&1
if errorlevel 1 (
    echo   ⚠ Gagal clear application cache
) else (
    echo   ✓ Application cache sudah di-clear
)

php artisan route:clear >nul 2>&1
if errorlevel 1 (
    echo   ⚠ Gagal clear route cache
) else (
    echo   ✓ Route cache sudah di-clear
)

php artisan view:clear >nul 2>&1
if errorlevel 1 (
    echo   ⚠ Gagal clear view cache
) else (
    echo   ✓ View cache sudah di-clear
)
echo.

REM ============================================
REM 6. REKOMENDASI
REM ============================================
echo [6] Rekomendasi...
echo.

echo   ✅ IP sudah diupdate di:
echo   1. File .env (APP_URL)
echo   2. File httpd-vhosts.conf (ServerAlias)
echo   3. Cache sudah di-clear
echo.
echo   ⚠ PENTING: Restart Apache sekarang!
echo   - XAMPP Control Panel → Stop Apache → Start Apache
echo.
echo   URL baru untuk akses:
echo   - http://%IP_BARU%:%PORT%/
echo   - http://localhost:%PORT%/
echo.

echo ============================================
echo   Update IP Selesai
echo ============================================
echo.

:end
pause

