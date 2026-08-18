@echo off
REM ============================================
REM Script untuk menjalankan Laravel Development Server
REM dengan akses dari IP Publik
REM ============================================
REM
REM CATATAN PENTING:
REM - Server akan listen di 0.0.0.0 (semua interface)
REM - Akses via IP publik memerlukan port forwarding di router
REM - Pastikan firewall sudah dibuka
REM ============================================

echo.
echo ============================================
echo   Laravel Development Server (Public IP)
echo   E-Rapor SMK Multistudi High School Batam
echo ============================================
echo.

REM Set Port
set SERVER_PORT=8000

REM Gunakan 0.0.0.0 untuk listen di semua network interface
REM Ini memungkinkan akses via IP lokal, IP publik, atau localhost
set SERVER_HOST=0.0.0.0

echo Menjalankan server di semua interface (0.0.0.0:%SERVER_PORT%)
echo.
echo Server bisa diakses via:
echo - Localhost: http://localhost:%SERVER_PORT%
echo - IP Lokal: http://[IP_LOKAL]:%SERVER_PORT%
echo - IP Publik: http://[IP_PUBLIK]:%SERVER_PORT% (jika port forwarding sudah setup)
echo.
echo CATATAN:
echo - Untuk akses via IP publik, setup port forwarding di router
echo - Forward port %SERVER_PORT% ke IP lokal komputer ini
echo - Pastikan firewall sudah dibuka (jalankan setup_firewall_laravel.bat)
echo.
echo Tekan Ctrl+C untuk menghentikan server
echo.

REM Jalankan artisan serve dengan 0.0.0.0
php artisan serve --host=%SERVER_HOST% --port=%SERVER_PORT%

pause

