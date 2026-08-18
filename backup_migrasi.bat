@echo off
title Program Backup E-Rapor (Persiapan Migrasi)
echo ==========================================================
echo     Program Backup E-Rapor (Persiapan Migrasi Perangkat)
echo ==========================================================
echo.
echo Program ini akan melakukan backup database dan aplikasi Anda.
echo Hasil backup akan disimpan di folder C:\backup_eraport
echo.
pause

set BACKUP_DIR=C:\backup_eraport
set DB_USER=root
set DB_NAME=raport_mhs
set DB_FILE=%BACKUP_DIR%\backup_raport_mhs.sql

echo.
echo Mempersiapkan folder backup di %BACKUP_DIR%...
if not exist "%BACKUP_DIR%" mkdir "%BACKUP_DIR%"

echo.
echo [1/3] Melakukan backup database MySQL (%DB_NAME%)...
c:\xampp\mysql\bin\mysqldump.exe -u %DB_USER% %DB_NAME% > "%DB_FILE%"
if %ERRORLEVEL% NEQ 0 (
    echo [ERROR] Gagal backup database! Pastikan MySQL di XAMPP berjalan,
    echo         atau password database tidak diset di script ini.
) else (
    echo [SUKSES] Database berhasil dibackup ke %DB_FILE%
)

echo.
echo [2/3] Menyalin file konfigurasi .env...
copy .env "%BACKUP_DIR%\.env.backup" >nul
echo [SUKSES] File konfigurasi berhasil disalin.

echo.
echo [3/3] Melakukan backup file aplikasi...
echo Menyalin folder eraportmhs ke %BACKUP_DIR%\eraportmhs_files
echo Proses ini mungkin memakan waktu beberapa menit. Mohon tunggu...
xcopy /E /I /H /Y "C:\xampp\htdocs\eraportmhs" "%BACKUP_DIR%\eraportmhs_files" >nul

echo [SUKSES] File aplikasi berhasil disalin.

echo.
echo ==========================================================
echo PROSES BACKUP SELESAI!
echo ==========================================================
echo Silakan copy folder "%BACKUP_DIR%" ke flashdisk atau perangkat baru Anda.
echo Untuk panduan memindahkan aplikasi (Restore), silakan baca file:
echo "MIGRASI_KE_KOMPUTER_LAIN.md" yang ada di dalam folder aplikasi.
echo.
pause
