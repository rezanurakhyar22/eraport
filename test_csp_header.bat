@echo off
REM ============================================
REM Test CSP Header Configuration
REM E-Rapor SMK Multistudi High School Batam
REM ============================================

echo.
echo ============================================
echo   Test CSP Header Configuration
echo   E-Rapor SMK Multistudi High School Batam
echo ============================================
echo.

set HTACCESS_FILE=public\.htaccess

if not exist "%HTACCESS_FILE%" (
    echo   ❌ File .htaccess tidak ditemukan: %HTACCESS_FILE%
    goto :end
)

echo [1] Cek CSP Header di .htaccess...
echo.

findstr /C:"Content-Security-Policy" "%HTACCESS_FILE%" >nul
if errorlevel 1 (
    echo   ❌ CSP Header TIDAK ditemukan di .htaccess
    echo   ⚠ Pastikan CSP sudah dikonfigurasi
) else (
    echo   ✓ CSP Header ditemukan di .htaccess
    echo.
    echo   CSP Configuration:
    findstr /C:"Content-Security-Policy" "%HTACCESS_FILE%"
)
echo.

echo [2] Cek mod_headers aktif...
echo.
echo   ⚠ Pastikan mod_headers aktif di Apache
echo   ⚠ Cek di: C:\xampp\apache\conf\httpd.conf
echo   ⚠ Pastikan ada baris: LoadModule headers_module modules/mod_headers.so
echo   ⚠ (Tanpa tanda # di depan)
echo.

echo [3] Rekomendasi Testing...
echo.
echo   Untuk test CSP header:
echo.
echo   1. ✅ Restart Apache setelah perubahan .htaccess
echo   2. ✅ Test di browser dengan Developer Tools (F12)
echo      - Buka tab Network
echo      - Reload halaman
echo      - Cek Response Headers untuk Content-Security-Policy
echo.
echo   3. ✅ Test di securityheaders.com:
echo      https://securityheaders.com/?q=http://103.248.199.170:8080
echo.
echo   4. ✅ Test di CSP Evaluator:
echo      https://csp-evaluator.withgoogle.com/
echo.
echo   5. ✅ Monitor browser console untuk CSP violations:
echo      - Buka Developer Tools (F12)
echo      - Tab Console
echo      - Reload halaman
echo      - Cek untuk error CSP violations
echo.

echo ============================================
echo   Test Configuration Selesai
echo ============================================
echo.

endlocal
pause

