<?php
/**
 * Script Update IP/URL untuk E-Rapor SMK Multistudi High School Batam
 * 
 * Script ini membantu update konfigurasi saat IP atau URL aplikasi berubah
 * 
 * Cara penggunaan:
 *   php update_ip.php
 */

echo "========================================\n";
echo "  Update IP/URL - E-Rapor\n";
echo "========================================\n\n";

// Cek apakah file .env ada
if (!file_exists('.env')) {
    echo "❌ ERROR: File .env tidak ditemukan!\n";
    echo "   Silakan buat file .env dari .env.example terlebih dahulu.\n";
    exit(1);
}

// Baca file .env
$envContent = file_get_contents('.env');
$envLines = explode("\n", $envContent);

// Tampilkan konfigurasi saat ini
echo "📋 Konfigurasi Saat Ini:\n";
echo "----------------------------------------\n";
$currentAppUrl = '';
$currentDbHost = '';

foreach ($envLines as $line) {
    if (preg_match('/^APP_URL=(.+)$/i', $line, $matches)) {
        $currentAppUrl = trim($matches[1]);
        echo "   APP_URL: " . $currentAppUrl . "\n";
    }
    if (preg_match('/^DB_HOST=(.+)$/i', $line, $matches)) {
        $currentDbHost = trim($matches[1]);
        echo "   DB_HOST: " . $currentDbHost . "\n";
    }
}
echo "\n";

// Minta input baru
echo "🔧 Masukkan Konfigurasi Baru:\n";
echo "----------------------------------------\n";

// Input APP_URL
echo "Masukkan APP_URL baru";
if ($currentAppUrl) {
    echo " (saat ini: {$currentAppUrl})";
}
echo ":\n";
echo "   Contoh: http://192.168.1.100/eraportmhs\n";
echo "   Contoh: https://domain.com/eraportmhs\n";
echo "   Contoh: http://localhost/eraportmhs\n";
echo "   Tekan Enter untuk skip: ";

$handle = fopen("php://stdin", "r");
$newAppUrl = trim(fgets($handle));
fclose($handle);

if (empty($newAppUrl)) {
    $newAppUrl = $currentAppUrl;
    echo "   ⚠️  Menggunakan APP_URL yang ada: {$newAppUrl}\n";
} else {
    echo "   ✓ APP_URL baru: {$newAppUrl}\n";
}
echo "\n";

// Input DB_HOST (opsional)
echo "Masukkan DB_HOST baru";
if ($currentDbHost) {
    echo " (saat ini: {$currentDbHost})";
}
echo ":\n";
echo "   Contoh: localhost\n";
echo "   Contoh: 127.0.0.1\n";
echo "   Contoh: 192.168.1.100\n";
echo "   Tekan Enter untuk skip: ";

$handle = fopen("php://stdin", "r");
$newDbHost = trim(fgets($handle));
fclose($handle);

if (empty($newDbHost)) {
    $newDbHost = $currentDbHost;
    echo "   ⚠️  Menggunakan DB_HOST yang ada: {$newDbHost}\n";
} else {
    echo "   ✓ DB_HOST baru: {$newDbHost}\n";
}
echo "\n";

// Konfirmasi
echo "⚠️  KONFIRMASI PERUBAHAN:\n";
echo "----------------------------------------\n";
echo "   APP_URL: {$currentAppUrl} → {$newAppUrl}\n";
if ($newDbHost !== $currentDbHost) {
    echo "   DB_HOST: {$currentDbHost} → {$newDbHost}\n";
} else {
    echo "   DB_HOST: {$newDbHost} (tidak berubah)\n";
}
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
    // Baris lainnya tetap sama
    else {
        $updatedLines[] = $line;
    }
}

// Tulis kembali ke file .env
$newEnvContent = implode("\n", $updatedLines);
file_put_contents('.env', $newEnvContent);

echo "\n✅ File .env berhasil diupdate!\n\n";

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
    if ($returnVar !== 0) {
        echo "   ⚠️  Warning: Command mungkin gagal (cek manual)\n";
    }
}

echo "\n✅ Cache berhasil dibersihkan!\n\n";

// Rebuild cache untuk production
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

// Selesai
echo "========================================\n";
echo "  ✅ UPDATE SELESAI!\n";
echo "========================================\n\n";
echo "📝 Langkah selanjutnya:\n";
echo "   1. Test aplikasi dengan URL/IP baru\n";
echo "   2. Pastikan semua fitur berfungsi\n";
echo "   3. Jika ada error, lihat file IP_CHANGE_GUIDE.md\n";
echo "\n";
echo "🌐 URL baru: {$newAppUrl}\n";
echo "\n";

