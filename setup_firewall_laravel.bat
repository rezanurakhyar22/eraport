@echo off
REM ========================================
REM Script untuk membuka port 8000 di Windows Firewall
REM untuk Laravel Development Server
REM Jalankan sebagai Administrator
REM ========================================

echo ========================================
echo   Setup Firewall untuk Laravel Dev Server
echo   Port 8000
echo ========================================
echo.

REM Cek apakah running as admin
net session >nul 2>&1
if %errorLevel% neq 0 (
    echo ERROR: Script ini harus dijalankan sebagai Administrator!
    echo.
    echo Cara menjalankan sebagai Administrator:
    echo 1. Klik kanan pada file ini
    echo 2. Pilih "Run as administrator"
    echo.
    pause
    exit /b 1
)

echo Membuka port 8000 di Windows Firewall...
echo.

REM Cek apakah netsh ada di PATH
where netsh >nul 2>&1
if %errorLevel% neq 0 (
    echo [WARNING] netsh tidak ditemukan di PATH
    echo Mencoba menggunakan full path...
    set NETSH_PATH=%SystemRoot%\System32\netsh.exe
) else (
    set NETSH_PATH=netsh
)

REM Tambahkan firewall rule untuk port 8000 (Inbound)
echo [1/2] Menambahkan Inbound Rule untuk port 8000...
%NETSH_PATH% advfirewall firewall add rule name="Laravel Dev Server Port 8000 (Inbound)" dir=in action=allow protocol=TCP localport=8000 >nul 2>&1
if %errorLevel% equ 0 (
    echo    [OK] Inbound Rule berhasil ditambahkan
) else (
    echo    [WARNING] Gagal menambahkan Inbound Rule (mungkin sudah ada)
)

REM Tambahkan firewall rule untuk port 8000 (Outbound)
echo [2/2] Menambahkan Outbound Rule untuk port 8000...
%NETSH_PATH% advfirewall firewall add rule name="Laravel Dev Server Port 8000 (Outbound)" dir=out action=allow protocol=TCP localport=8000 >nul 2>&1
if %errorLevel% equ 0 (
    echo    [OK] Outbound Rule berhasil ditambahkan
) else (
    echo    [WARNING] Gagal menambahkan Outbound Rule (mungkin sudah ada)
)

echo.
echo ========================================
echo   Setup Firewall Selesai!
echo ========================================
echo.
echo Port 8000 sudah dibuka di Windows Firewall.
echo Server Laravel sekarang bisa diakses dari komputer lain di jaringan.
echo.
echo Untuk test, jalankan server dengan:
echo   start_server.bat
echo.
echo Lalu akses dari komputer lain:
echo   http://IP_KOMPUTER_ANDA:8000
echo.
pause

