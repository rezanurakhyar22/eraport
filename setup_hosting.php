<?php
/**
 * Script Setup Hosting untuk E-Rapor SMK Multistudi High School Batam
 * 
 * Script ini membantu setup aplikasi untuk hosting
 * Jalankan: php setup_hosting.php
 */

echo "=== Setup Hosting E-Rapor ===\n\n";

// Tentukan tipe hosting
echo "Pilih tipe hosting:\n";
echo "1. Root Domain (contoh: https://eraport.domain.com)\n";
echo "2. Subfolder (contoh: https://domain.com/eraportmhs)\n";
echo "3. Subdomain (contoh: https://eraport.domain.com)\n";
echo "Pilihan (1/2/3): ";

$handle = fopen("php://stdin", "r");
$choice = trim(fgets($handle));
fclose($handle);

$folderName = 'eraportmhs';

if ($choice == '2') {
    echo "Masukkan nama folder aplikasi (default: eraportmhs): ";
    $handle = fopen("php://stdin", "r");
    $input = trim(fgets($handle));
    fclose($handle);
    if (!empty($input)) {
        $folderName = $input;
    }
}

// Setup .htaccess
if ($choice == '1' || $choice == '3') {
    // Root domain atau subdomain
    if (copy('.htaccess.root', '.htaccess')) {
        echo "✓ File .htaccess untuk root domain berhasil dibuat\n";
    } else {
        echo "✗ Gagal membuat file .htaccess\n";
    }
} elseif ($choice == '2') {
    // Subfolder
    $htaccessContent = file_get_contents('.htaccess.subfolder');
    $htaccessContent = str_replace('eraportmhs', $folderName, $htaccessContent);
    file_put_contents('.htaccess', $htaccessContent);
    echo "✓ File .htaccess untuk subfolder berhasil dibuat\n";
}

// Setup .env
if (!file_exists('.env')) {
    if (file_exists('.env.example')) {
        copy('.env.example', '.env');
        echo "✓ File .env berhasil dibuat dari .env.example\n";
    } else {
        echo "⚠ File .env.example tidak ditemukan. Silakan buat file .env secara manual.\n";
    }
} else {
    echo "✓ File .env sudah ada\n";
}

// Set permissions
echo "\n=== Setting Permissions ===\n";
if (is_dir('storage')) {
    chmod('storage', 0755);
    echo "✓ Folder storage: 755\n";
}
if (is_dir('bootstrap/cache')) {
    chmod('bootstrap/cache', 0755);
    echo "✓ Folder bootstrap/cache: 755\n";
}

echo "\n=== Setup Selesai ===\n";
echo "Langkah selanjutnya:\n";
echo "1. Edit file .env dan sesuaikan konfigurasi database dan APP_URL\n";
echo "2. Import database dari file raport_mhs.sql\n";
echo "3. Jalankan: php artisan key:generate\n";
echo "4. Jalankan: php artisan config:cache\n";
echo "5. Test aplikasi di browser\n";

