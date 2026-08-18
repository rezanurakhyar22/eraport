@echo off
REM Script untuk membuka Windows Firewall GUI
REM Tidak perlu Administrator untuk membuka GUI

echo ========================================
echo   Membuka Windows Firewall GUI
echo ========================================
echo.
echo Instruksi:
echo 1. Klik "Inbound Rules" di panel kiri
echo 2. Klik "New Rule..." di panel kanan
echo 3. Pilih "Port" ^> Next
echo 4. Pilih "TCP" dan masukkan port: 8080
echo 5. Pilih "Allow the connection" ^> Next
echo 6. Centang semua (Domain, Private, Public) ^> Next
echo 7. Beri nama: Apache HTTP Server 8080
echo 8. Klik Finish
echo.
echo Membuka Windows Firewall...
echo.

REM Buka Windows Firewall dengan Advanced Security
start wf.msc

echo.
echo Windows Firewall GUI sudah dibuka!
echo Ikuti instruksi di atas untuk membuat rule baru.
echo.
pause

