@echo off
REM ============================================
REM Script untuk menjalankan Laravel Development Server
REM dengan IP dan Port tertentu
REM ============================================

echo.
echo ============================================
echo   Laravel Development Server
echo   E-Rapor SMK Multistudi High School Batam
echo ============================================
echo.

REM Set IP dan Port
REM CATATAN: Gunakan IP LOKAL komputer Anda (bukan IP publik)
REM Cek IP dengan: ipconfig
REM Untuk IP publik, gunakan: start_server_public.bat
set SERVER_HOST=192.168.8.245
set SERVER_PORT=8000

echo Menjalankan server di: http://%SERVER_HOST%:%SERVER_PORT%
echo.
echo CATATAN PENTING:
echo - Gunakan IP LOKAL (192.168.x.x) bukan IP PUBLIK
echo - Untuk IP publik, gunakan: start_server_public.bat
echo - Cek IP lokal dengan: ipconfig
echo.
echo Tekan Ctrl+C untuk menghentikan server
echo.

REM Jalankan artisan serve
php artisan serve --host=%SERVER_HOST% --port=%SERVER_PORT%

pause

