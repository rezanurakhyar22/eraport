@echo off
REM ============================================
REM Script untuk Setup Virtual Host Apache
REM untuk Akses via IP Lokal dan IP Publik
REM ============================================

set HTTPD_VHOSTS=C:\xampp\apache\conf\extra\httpd-vhosts.conf
set HTTPD_CONF=C:\xampp\apache\conf\httpd.conf

echo.
echo ============================================
echo   Setup Virtual Host Apache
echo   untuk Akses via IP Lokal dan IP Publik
echo ============================================
echo.

REM Cek apakah file ada
if not exist "%HTTPD_VHOSTS%" (
    echo ERROR: File httpd-vhosts.conf tidak ditemukan!
    echo Lokasi: %HTTPD_VHOSTS%
    pause
    exit /b 1
)

if not exist "%HTTPD_CONF%" (
    echo ERROR: File httpd.conf tidak ditemukan!
    echo Lokasi: %HTTPD_CONF%
    pause
    exit /b 1
)

echo [1] Backup file konfigurasi...
copy "%HTTPD_VHOSTS%" "%HTTPD_VHOSTS%.backup.%date:~-4,4%%date:~-7,2%%date:~-10,2%_%time:~0,2%%time:~3,2%%time:~6,2%" >nul
echo   ✓ Backup httpd-vhosts.conf dibuat
echo.

echo [2] Cek apakah virtual host sudah ada...
findstr /C:"eraportmhs" "%HTTPD_VHOSTS%" >nul
if not errorlevel 1 (
    echo   ⚠ Virtual host untuk eraportmhs sudah ada
    echo   Apakah Anda ingin menambahkannya lagi? (Y/N)
    set /p CONFIRM=
    if /i not "%CONFIRM%"=="Y" (
        echo   Dibatalkan.
        pause
        exit /b 0
    )
)
echo.

echo [3] Cek apakah httpd-vhosts.conf di-include di httpd.conf...
findstr /C:"httpd-vhosts.conf" "%HTTPD_CONF%" | findstr /V "^#" >nul
if errorlevel 1 (
    echo   ⚠ httpd-vhosts.conf belum di-include di httpd.conf
    echo   Tambahkan baris berikut di httpd.conf:
    echo   Include conf/extra/httpd-vhosts.conf
    echo.
    echo   Apakah Anda ingin menambahkannya sekarang? (Y/N)
    set /p ADD_INCLUDE=
    if /i "%ADD_INCLUDE%"=="Y" (
        echo   Menambahkan Include ke httpd.conf...
        echo. >> "%HTTPD_CONF%"
        echo # Include virtual hosts >> "%HTTPD_CONF%"
        echo Include conf/extra/httpd-vhosts.conf >> "%HTTPD_CONF%"
        echo   ✓ Include sudah ditambahkan
    )
) else (
    echo   ✓ httpd-vhosts.conf sudah di-include
)
echo.

echo [4] Menambahkan virtual host...
(
    echo.
    echo # ============================================
    echo # Virtual Host untuk E-Rapor
    echo # Akses via IP Lokal dan IP Publik
    echo # ============================================
    echo ^<VirtualHost *:8080^>
    echo     # Akses via localhost
    echo     ServerName localhost
    echo     # Akses via IP lokal (ganti dengan IP Anda)
    echo     ServerAlias 192.168.8.245
    echo     # Akses via IP publik (ganti dengan IP publik Anda)
    echo     ServerAlias 103.248.199.170
    echo.
    echo     DocumentRoot "C:/xampp/htdocs/eraportmhs/public"
    echo.
    echo     ErrorLog "C:/xampp/apache/logs/eraport_error.log"
    echo     CustomLog "C:/xampp/apache/logs/eraport_access.log" combined
    echo.
    echo     ^<Directory "C:/xampp/htdocs/eraportmhs/public"^>
    echo         Options -Indexes +FollowSymLinks
    echo         AllowOverride All
    echo         Require all granted
    echo     ^</Directory^>
    echo ^</VirtualHost^>
) >> "%HTTPD_VHOSTS%"

echo   ✓ Virtual host sudah ditambahkan
echo.

echo [5] Verifikasi...
echo   Virtual host yang ditambahkan:
findstr /C:"eraportmhs" "%HTTPD_VHOSTS%"
echo.

echo ============================================
echo   Setup Selesai!
echo ============================================
echo.
echo CATATAN PENTING:
echo 1. Edit file httpd-vhosts.conf untuk menyesuaikan IP
echo 2. Lokasi: %HTTPD_VHOSTS%
echo 3. Ganti ServerAlias dengan IP lokal dan IP publik Anda
echo 4. RESTART APACHE setelah perubahan!
echo.
echo IP Lokal yang terdeteksi: 192.168.8.245
echo (Edit di httpd-vhosts.conf jika berbeda)
echo.

pause










