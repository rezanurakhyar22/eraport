@echo off
REM Script untuk membuka port 8080 di Windows Firewall
REM Jalankan sebagai Administrator

echo ========================================
echo   Setup Firewall untuk Apache Port 8080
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

echo Membuka port 8080 di Windows Firewall...
echo.

REM Cek apakah netsh ada di PATH
where netsh >nul 2>&1
if %errorLevel% neq 0 (
    echo [WARNING] netsh tidak ditemukan di PATH
    echo Mencoba menggunakan full path...
    set NETSHPATH=%SystemRoot%\System32\netsh.exe
) else (
    set NETSHPATH=netsh
)

REM Gunakan netsh untuk membuka port (kompatibel dengan semua Windows)
"%NETSHPATH%" advfirewall firewall add rule name="Apache HTTP Server 8080" dir=in action=allow protocol=TCP localport=8080

if %errorLevel% equ 0 (
    echo.
    echo [OK] Port 8080 berhasil dibuka di Windows Firewall!
    echo.
) else (
    echo.
    echo [ERROR] Gagal membuka port 8080 menggunakan netsh
    echo.
    echo ========================================
    echo   SOLUSI ALTERNATIF
    echo ========================================
    echo.
    echo Gunakan cara manual via GUI:
    echo 1. Tekan Windows + R
    echo 2. Ketik: wf.msc
    echo 3. Klik "Inbound Rules" ^> "New Rule"
    echo 4. Pilih "Port" ^> Next
    echo 5. Pilih "TCP" dan masukkan port: 8080
    echo 6. Pilih "Allow the connection"
    echo 7. Centang semua profile
    echo 8. Beri nama: Apache HTTP Server 8080
    echo.
    echo Atau gunakan PowerShell (Run as Administrator):
    echo New-NetFirewallRule -DisplayName "Apache HTTP Server 8080" -Direction Inbound -Protocol TCP -LocalPort 8080 -Action Allow
    echo.
)

echo ========================================
echo   Selesai!
echo ========================================
echo.
pause

