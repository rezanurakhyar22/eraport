@echo off
title Program Restore E-Rapor (Setelah Migrasi)
echo ==========================================================
echo     Program Restore E-Rapor (Memulihkan di Perangkat Baru)
echo ==========================================================
echo.
echo Pastikan XAMPP sudah terinstall di C:\xampp
echo Pastikan Apache dan MySQL di XAMPP SUDAH DIJALANKAN (START).
echo.
echo Program ini akan:
echo 1. Membuat database 'raport_mhs'
echo 2. Mengimport file SQL ke MySQL
echo 3. Membuka folder tujuan htdocs untuk dipindahkan secara manual (jika dari script ini)
echo.
pause

set DB_USER=root
set DB_NAME=raport_mhs

echo.
echo [1/2] Membuat dan Mengimport Database MySQL (%DB_NAME%)...

:: Buat database jika belum ada
c:\xampp\mysql\bin\mysql.exe -u %DB_USER% -e "CREATE DATABASE IF NOT EXISTS %DB_NAME% CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"

:: Import database
if exist "backup_raport_mhs.sql" (
    c:\xampp\mysql\bin\mysql.exe -u %DB_USER% %DB_NAME% < "backup_raport_mhs.sql"
    if %ERRORLEVEL% NEQ 0 (
        echo [ERROR] Gagal import database. Pastikan MySQL berjalan.
    ) else (
        echo [SUKSES] Database berhasil di-import dari backup_raport_mhs.sql
    )
) else if exist "..\backup_raport_mhs.sql" (
    c:\xampp\mysql\bin\mysql.exe -u %DB_USER% %DB_NAME% < "..\backup_raport_mhs.sql"
    if %ERRORLEVEL% NEQ 0 (
        echo [ERROR] Gagal import database.
    ) else (
        echo [SUKSES] Database berhasil di-import dari ..\backup_raport_mhs.sql
    )
) else (
    echo [WARNING] File backup_raport_mhs.sql tidak ditemukan di folder ini.
    echo Silakan import database secara manual melalui phpMyAdmin.
)

echo.
echo [2/2] Proses File Aplikasi...
echo Jika Anda menjalankan ini dari folder backup (misal C:\backup_eraport\eraportmhs_files),
echo pastikan folder ini dicopy ke C:\xampp\htdocs\eraportmhs
echo.
echo Membuka folder C:\xampp\htdocs ...
if not exist "C:\xampp\htdocs\eraportmhs" (
    mkdir "C:\xampp\htdocs\eraportmhs"
)
explorer "C:\xampp\htdocs"

echo.
echo ==========================================================
echo PROSES SELESAI!
echo ==========================================================
echo Jangan lupa untuk mengecek file .env dan menyesuaikan APP_URL
echo dengan IP komputer baru Anda jika diperlukan.
echo Baca file MIGRASI_KE_KOMPUTER_LAIN.md untuk detail lengkap.
echo.
pause
