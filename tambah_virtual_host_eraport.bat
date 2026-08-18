@echo off
REM ============================================
REM Script untuk Menambahkan Virtual Host E-Rapor
REM ke httpd-vhosts.conf
REM ============================================

set HTTPD_VHOSTS=C:\xampp\apache\conf\extra\httpd-vhosts.conf
set VHOST_TEMPLATE=httpd-vhosts-eraport.conf

echo.
echo ============================================
echo   Tambah Virtual Host E-Rapor
echo   ke httpd-vhosts.conf
echo ============================================
echo.

REM Cek apakah file httpd-vhosts.conf ada
if not exist "%HTTPD_VHOSTS%" (
    echo ERROR: File httpd-vhosts.conf tidak ditemukan!
    echo Lokasi: %HTTPD_VHOSTS%
    pause
    exit /b 1
)

REM Cek apakah template ada
if not exist "%VHOST_TEMPLATE%" (
    echo ERROR: File template tidak ditemukan!
    echo Lokasi: %VHOST_TEMPLATE%
    pause
    exit /b 1
)

echo [1] Backup file httpd-vhosts.conf...
copy "%HTTPD_VHOSTS%" "%HTTPD_VHOSTS%.backup.%date:~-4,4%%date:~-7,2%%date:~-10,2%_%time:~0,2%%time:~3,2%%time:~6,2%" >nul
echo   ✓ Backup dibuat
echo.

echo [2] Cek apakah virtual host eraportmhs sudah ada...
findstr /C:"eraportmhs" "%HTTPD_VHOSTS%" | findstr /V "^#" >nul
if not errorlevel 1 (
    echo   ⚠ Virtual host untuk eraportmhs sudah ada
    echo   Apakah Anda ingin menambahkannya lagi? (Y/N)
    set /p CONFIRM=
    if /i not "%CONFIRM%"=="Y" (
        echo   Dibatalkan.
        pause
        exit /b 0
    )
    echo   Menambahkan virtual host baru...
) else (
    echo   Virtual host untuk eraportmhs belum ada
    echo   Menambahkan virtual host...
)
echo.

echo [3] Menambahkan virtual host dari template...
(
    echo.
    echo # ============================================
    echo # Virtual Host untuk E-Rapor
    echo # Ditambahkan pada: %date% %time%
    echo # ============================================
    type "%VHOST_TEMPLATE%"
) >> "%HTTPD_VHOSTS%"

echo   ✓ Virtual host sudah ditambahkan
echo.

echo [4] Verifikasi...
echo   Virtual host yang ditambahkan:
findstr /C:"eraportmhs" "%HTTPD_VHOSTS%" | findstr /V "^#" | Select-Object -First 5
echo.

echo ============================================
echo   Selesai!
echo ============================================
echo.
echo CATATAN PENTING:
echo 1. Edit file httpd-vhosts.conf untuk menyesuaikan IP
echo 2. Lokasi: %HTTPD_VHOSTS%
echo 3. Ganti ServerAlias dengan IP lokal dan IP publik Anda
echo 4. RESTART APACHE setelah perubahan!
echo.
echo IP yang perlu di-set:
echo - IP Lokal: 192.168.8.245 (cek dengan ipconfig)
echo - IP Publik: 103.248.199.170 (ganti dengan IP publik Anda)
echo.

pause










