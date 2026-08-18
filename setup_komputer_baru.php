<?php
/**
 * Script Setup untuk Komputer Baru - E-Rapor SMK Multistudi High School Batam
 * 
 * Script ini membantu setup aplikasi di komputer baru setelah migrasi
 * 
 * Cara penggunaan:
 *   php setup_komputer_baru.php
 */

echo "========================================\n";
echo "  Setup Komputer Baru - E-Rapor\n";
echo "========================================\n\n";

// Cek apakah sudah di folder aplikasi
if (!file_exists('artisan')) {
    echo "❌ ERROR: File artisan tidak ditemukan!\n";
    echo "   Pastikan Anda menjalankan script ini dari folder aplikasi.\n";
    exit(1);
}

// Cek apakah file .env ada
$envExists = file_exists('.env');
if (!$envExists) {
    echo "⚠️  File .env tidak ditemukan.\n";
    echo "   Membuat file .env dari .env.example...\n";
    
    if (file_exists('.env.example')) {
        copy('.env.example', '.env');
        echo "   ✓ File .env berhasil dibuat.\n\n";
    } else {
        echo "   ❌ File .env.example tidak ditemukan!\n";
        echo "   Silakan buat file .env secara manual.\n";
        exit(1);
    }
}

// Baca file .env
$envContent = file_get_contents('.env');
$envLines = explode("\n", $envContent);

// Tampilkan konfigurasi saat ini
echo "📋 Konfigurasi Saat Ini:\n";
echo "----------------------------------------\n";
$currentAppUrl = '';
$currentDbHost = '';
$currentDbDatabase = '';
$currentDbUsername = '';
$currentDbPassword = '';

foreach ($envLines as $line) {
    if (preg_match('/^APP_URL=(.+)$/i', $line, $matches)) {
        $currentAppUrl = trim($matches[1]);
        echo "   APP_URL: " . $currentAppUrl . "\n";
    }
    if (preg_match('/^DB_HOST=(.+)$/i', $line, $matches)) {
        $currentDbHost = trim($matches[1]);
        echo "   DB_HOST: " . $currentDbHost . "\n";
    }
    if (preg_match('/^DB_DATABASE=(.+)$/i', $line, $matches)) {
        $currentDbDatabase = trim($matches[1]);
        echo "   DB_DATABASE: " . $currentDbDatabase . "\n";
    }
    if (preg_match('/^DB_USERNAME=(.+)$/i', $line, $matches)) {
        $currentDbUsername = trim($matches[1]);
        echo "   DB_USERNAME: " . $currentDbUsername . "\n";
    }
    if (preg_match('/^DB_PASSWORD=(.+)$/i', $line, $matches)) {
        $currentDbPassword = trim($matches[1]);
        echo "   DB_PASSWORD: " . (empty($currentDbPassword) ? '(kosong)' : '***') . "\n";
    }
}
echo "\n";

// Deteksi IP komputer
echo "🔍 Deteksi IP Komputer:\n";
echo "----------------------------------------\n";
$ipAddress = 'localhost';

// Windows
if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
    exec('ipconfig', $output);
    foreach ($output as $line) {
        if (preg_match('/IPv4.*?(\d+\.\d+\.\d+\.\d+)/', $line, $matches)) {
            $ipAddress = $matches[1];
            break;
        }
    }
} else {
    // Linux/Mac
    exec('hostname -I 2>/dev/null', $output);
    if (!empty($output[0])) {
        $ips = explode(' ', trim($output[0]));
        $ipAddress = $ips[0];
    } else {
        exec('ifconfig | grep "inet " | grep -v 127.0.0.1', $output);
        if (!empty($output[0]) && preg_match('/(\d+\.\d+\.\d+\.\d+)/', $output[0], $matches)) {
            $ipAddress = $matches[1];
        }
    }
}

echo "   IP Address: {$ipAddress}\n";
echo "   Localhost: localhost\n";
echo "\n";

// Minta input konfigurasi
echo "🔧 Masukkan Konfigurasi Baru:\n";
echo "----------------------------------------\n";

// Input APP_URL
echo "Masukkan APP_URL:\n";
echo "   1. http://localhost/eraportmhs (untuk localhost saja)\n";
echo "   2. http://{$ipAddress}/eraportmhs (untuk akses dari jaringan lokal)\n";
echo "   3. Custom URL\n";
echo "   Pilihan (1/2/3): ";

$handle = fopen("php://stdin", "r");
$choice = trim(fgets($handle));
fclose($handle);

if ($choice == '1') {
    $newAppUrl = 'http://localhost/eraportmhs';
} elseif ($choice == '2') {
    $newAppUrl = "http://{$ipAddress}/eraportmhs";
} else {
    echo "   Masukkan URL custom: ";
    $handle = fopen("php://stdin", "r");
    $newAppUrl = trim(fgets($handle));
    fclose($handle);
}

echo "   ✓ APP_URL: {$newAppUrl}\n\n";

// Input DB_HOST
echo "Masukkan DB_HOST:\n";
echo "   1. localhost (database di komputer ini)\n";
echo "   2. {$ipAddress} (database di komputer ini, akses dari jaringan)\n";
echo "   3. Custom IP/Host\n";
echo "   Pilihan (1/2/3): ";

$handle = fopen("php://stdin", "r");
$choice = trim(fgets($handle));
fclose($handle);

if ($choice == '1') {
    $newDbHost = 'localhost';
} elseif ($choice == '2') {
    $newDbHost = $ipAddress;
} else {
    echo "   Masukkan DB_HOST custom: ";
    $handle = fopen("php://stdin", "r");
    $newDbHost = trim(fgets($handle));
    fclose($handle);
}

echo "   ✓ DB_HOST: {$newDbHost}\n\n";

// Input DB_DATABASE
echo "Masukkan DB_DATABASE";
if ($currentDbDatabase) {
    echo " (saat ini: {$currentDbDatabase})";
}
echo ":\n";
echo "   Tekan Enter untuk menggunakan 'raport_mhs': ";

$handle = fopen("php://stdin", "r");
$newDbDatabase = trim(fgets($handle));
fclose($handle);

if (empty($newDbDatabase)) {
    $newDbDatabase = 'raport_mhs';
}

echo "   ✓ DB_DATABASE: {$newDbDatabase}\n\n";

// Input DB_USERNAME
echo "Masukkan DB_USERNAME";
if ($currentDbUsername) {
    echo " (saat ini: {$currentDbUsername})";
}
echo ":\n";
echo "   Tekan Enter untuk menggunakan 'root': ";

$handle = fopen("php://stdin", "r");
$newDbUsername = trim(fgets($handle));
fclose($handle);

if (empty($newDbUsername)) {
    $newDbUsername = 'root';
}

echo "   ✓ DB_USERNAME: {$newDbUsername}\n\n";

// Input DB_PASSWORD
echo "Masukkan DB_PASSWORD:\n";
echo "   Tekan Enter jika tidak ada password: ";

$handle = fopen("php://stdin", "r");
$newDbPassword = trim(fgets($handle));
fclose($handle);

echo "   ✓ DB_PASSWORD: " . (empty($newDbPassword) ? '(kosong)' : '***') . "\n\n";

// Konfirmasi
echo "⚠️  KONFIRMASI PERUBAHAN:\n";
echo "----------------------------------------\n";
echo "   APP_URL: {$currentAppUrl} → {$newAppUrl}\n";
echo "   DB_HOST: {$currentDbHost} → {$newDbHost}\n";
echo "   DB_DATABASE: {$currentDbDatabase} → {$newDbDatabase}\n";
echo "   DB_USERNAME: {$currentDbUsername} → {$newDbUsername}\n";
echo "   DB_PASSWORD: " . (empty($currentDbPassword) ? '(kosong)' : '***') . " → " . (empty($newDbPassword) ? '(kosong)' : '***') . "\n";
echo "\n";
echo "Lanjutkan update? (y/n): ";

$handle = fopen("php://stdin", "r");
$confirm = trim(strtolower(fgets($handle)));
fclose($handle);

if ($confirm !== 'y' && $confirm !== 'yes') {
    echo "\n❌ Update dibatalkan.\n";
    exit(0);
}

// Update file .env
echo "\n🔄 Memproses update...\n";

$updatedLines = [];
foreach ($envLines as $line) {
    // Update APP_URL
    if (preg_match('/^APP_URL=(.+)$/i', $line)) {
        $updatedLines[] = "APP_URL={$newAppUrl}";
        echo "   ✓ APP_URL diupdate\n";
    }
    // Update DB_HOST
    elseif (preg_match('/^DB_HOST=(.+)$/i', $line)) {
        $updatedLines[] = "DB_HOST={$newDbHost}";
        echo "   ✓ DB_HOST diupdate\n";
    }
    // Update DB_DATABASE
    elseif (preg_match('/^DB_DATABASE=(.+)$/i', $line)) {
        $updatedLines[] = "DB_DATABASE={$newDbDatabase}";
        echo "   ✓ DB_DATABASE diupdate\n";
    }
    // Update DB_USERNAME
    elseif (preg_match('/^DB_USERNAME=(.+)$/i', $line)) {
        $updatedLines[] = "DB_USERNAME={$newDbUsername}";
        echo "   ✓ DB_USERNAME diupdate\n";
    }
    // Update DB_PASSWORD
    elseif (preg_match('/^DB_PASSWORD=(.+)$/i', $line)) {
        $updatedLines[] = "DB_PASSWORD={$newDbPassword}";
        echo "   ✓ DB_PASSWORD diupdate\n";
    }
    // Baris lainnya tetap sama
    else {
        $updatedLines[] = $line;
    }
}

// Tulis kembali ke file .env
$newEnvContent = implode("\n", $updatedLines);
file_put_contents('.env', $newEnvContent);

echo "\n✅ File .env berhasil diupdate!\n\n";

// Generate application key
echo "🔑 Generate application key...\n";
exec('php artisan key:generate 2>&1', $output, $returnVar);
if ($returnVar === 0) {
    echo "   ✓ Application key berhasil di-generate\n";
} else {
    echo "   ⚠️  Warning: Gagal generate key (jalankan manual: php artisan key:generate)\n";
}
echo "\n";

// Install dependencies
echo "📦 Install dependencies...\n";
echo "   Menjalankan: composer install\n";
exec('composer install --no-interaction 2>&1', $output, $returnVar);
if ($returnVar === 0) {
    echo "   ✓ Dependencies berhasil di-install\n";
} else {
    echo "   ⚠️  Warning: Ada masalah dengan composer install\n";
    echo "   Cek output di atas untuk detail error\n";
}
echo "\n";

// Clear cache
echo "🧹 Membersihkan cache...\n";
$commands = [
    'php artisan config:clear',
    'php artisan cache:clear',
    'php artisan route:clear',
    'php artisan view:clear',
];

foreach ($commands as $cmd) {
    echo "   Menjalankan: {$cmd}\n";
    exec($cmd . ' 2>&1', $output, $returnVar);
}

echo "\n✅ Cache berhasil dibersihkan!\n\n";

// Rebuild cache
echo "🔨 Rebuild cache untuk production...\n";
$cacheCommands = [
    'php artisan config:cache',
    'php artisan route:cache',
    'php artisan view:cache',
];

foreach ($cacheCommands as $cmd) {
    echo "   Menjalankan: {$cmd}\n";
    exec($cmd . ' 2>&1', $output, $returnVar);
    if ($returnVar !== 0) {
        echo "   ⚠️  Warning: Command mungkin gagal (cek manual)\n";
    }
}

echo "\n✅ Cache berhasil di-rebuild!\n\n";

// Test koneksi database
echo "🔍 Test koneksi database...\n";
try {
    $pdo = new PDO(
        "mysql:host={$newDbHost};dbname={$newDbDatabase}",
        $newDbUsername,
        $newDbPassword
    );
    echo "   ✓ Koneksi database berhasil!\n";
} catch (PDOException $e) {
    echo "   ❌ Koneksi database gagal: " . $e->getMessage() . "\n";
    echo "   ⚠️  Pastikan database sudah dibuat dan di-import!\n";
}
echo "\n";

// Selesai
echo "========================================\n";
echo "  ✅ SETUP SELESAI!\n";
echo "========================================\n\n";
echo "📝 Langkah selanjutnya:\n";
echo "   1. Pastikan database sudah di-import dari backup\n";
echo "   2. Test aplikasi di browser: {$newAppUrl}\n";
echo "   3. Test login dengan berbagai role\n";
echo "   4. Test fitur utama aplikasi\n";
echo "\n";
echo "🌐 URL aplikasi: {$newAppUrl}\n";
echo "💾 Database: {$newDbDatabase} @ {$newDbHost}\n";
echo "\n";
echo "📖 Untuk panduan lengkap, lihat: MIGRASI_KE_KOMPUTER_LAIN.md\n";
echo "\n";

