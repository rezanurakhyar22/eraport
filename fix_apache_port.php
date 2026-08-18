<?php
/**
 * Script Fix Apache Port Error - XAMPP
 * 
 * Script ini membantu mengatasi error Apache port di XAMPP
 * 
 * Cara penggunaan:
 *   php fix_apache_port.php
 * 
 * Catatan: Jalankan sebagai Administrator untuk hasil maksimal
 */

echo "========================================\n";
echo "  Fix Apache Port Error - XAMPP\n";
echo "========================================\n\n";

// Deteksi OS
$isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';

if (!$isWindows) {
    echo "❌ Script ini hanya untuk Windows!\n";
    echo "   Untuk Linux/Mac, gunakan perintah manual.\n";
    exit(1);
}

// Cek apakah running as admin (Windows)
function isAdmin() {
    if (function_exists('exec')) {
        $output = [];
        exec('net session 2>&1', $output, $returnVar);
        return $returnVar === 0;
    }
    return false;
}

if (!isAdmin()) {
    echo "⚠️  WARNING: Script tidak berjalan sebagai Administrator!\n";
    echo "   Beberapa fungsi mungkin tidak berfungsi.\n";
    echo "   Untuk hasil maksimal, jalankan sebagai Administrator:\n";
    echo "   1. Klik kanan Command Prompt\n";
    echo "   2. Pilih 'Run as administrator'\n";
    echo "   3. Jalankan script ini lagi\n\n";
    echo "Lanjutkan? (y/n): ";
    $handle = fopen("php://stdin", "r");
    $confirm = trim(strtolower(fgets($handle)));
    fclose($handle);
    if ($confirm !== 'y' && $confirm !== 'yes') {
        exit(0);
    }
    echo "\n";
}

// Fungsi untuk kill process
function killProcess($processName) {
    $output = [];
    $returnVar = 0;
    
    // Cek apakah proses berjalan
    exec("tasklist | findstr /I \"{$processName}\"", $output, $returnVar);
    
    if (!empty($output)) {
        echo "   ✓ Proses {$processName} ditemukan\n";
        
        // Kill proses
        exec("taskkill /F /IM {$processName} 2>&1", $killOutput, $killReturnVar);
        
        if ($killReturnVar === 0) {
            echo "   ✓ Proses {$processName} berhasil dihentikan\n";
            return true;
        } else {
            echo "   ⚠️  Gagal menghentikan proses {$processName}\n";
            echo "      Coba manual dari Task Manager\n";
            return false;
        }
    } else {
        echo "   ℹ️  Proses {$processName} tidak berjalan\n";
        return true;
    }
}

// Fungsi untuk cek port
function checkPort($port) {
    $output = [];
    exec("netstat -ano | findstr :{$port}", $output, $returnVar);
    return !empty($output);
}

// Fungsi untuk get PID dari port
function getPIDFromPort($port) {
    $output = [];
    exec("netstat -ano | findstr :{$port}", $output, $returnVar);
    
    $pids = [];
    foreach ($output as $line) {
        if (preg_match('/\s+(\d+)\s*$/', $line, $matches)) {
            $pids[] = $matches[1];
        }
    }
    
    return array_unique($pids);
}

// Menu utama
echo "Pilih opsi:\n";
echo "----------------------------------------\n";
echo "1. Stop semua proses httpd.exe (Apache)\n";
echo "2. Cek port yang digunakan (80, 443, 8080)\n";
echo "3. Kill proses yang menggunakan port tertentu\n";
echo "4. Stop Apache Service\n";
echo "5. Semua di atas (recommended)\n";
echo "6. Keluar\n";
echo "\n";
echo "Pilihan (1-6): ";

$handle = fopen("php://stdin", "r");
$choice = trim(fgets($handle));
fclose($handle);

echo "\n";

switch ($choice) {
    case '1':
        echo "🛑 Menghentikan proses httpd.exe...\n";
        echo "----------------------------------------\n";
        killProcess('httpd.exe');
        echo "\n✅ Selesai!\n";
        echo "\nLangkah selanjutnya:\n";
        echo "1. Buka XAMPP Control Panel\n";
        echo "2. Klik Start pada Apache\n";
        break;
        
    case '2':
        echo "🔍 Mengecek port yang digunakan...\n";
        echo "----------------------------------------\n";
        
        $ports = [80, 443, 8080, 8081, 8443];
        
        foreach ($ports as $port) {
            if (checkPort($port)) {
                echo "   ⚠️  Port {$port} sedang digunakan\n";
                $pids = getPIDFromPort($port);
                if (!empty($pids)) {
                    echo "      PID: " . implode(', ', $pids) . "\n";
                    
                    // Cek nama proses
                    foreach ($pids as $pid) {
                        $processOutput = [];
                        exec("tasklist /FI \"PID eq {$pid}\" /FO CSV", $processOutput);
                        if (!empty($processOutput[1])) {
                            $processInfo = str_getcsv($processOutput[1]);
                            if (!empty($processInfo[0])) {
                                echo "      Proses: {$processInfo[0]}\n";
                            }
                        }
                    }
                }
            } else {
                echo "   ✓ Port {$port} tersedia\n";
            }
        }
        break;
        
    case '3':
        echo "🔪 Kill proses yang menggunakan port...\n";
        echo "----------------------------------------\n";
        echo "Masukkan port (contoh: 80, 443, 8080): ";
        
        $handle = fopen("php://stdin", "r");
        $port = trim(fgets($handle));
        fclose($handle);
        
        if (!is_numeric($port)) {
            echo "❌ Port harus berupa angka!\n";
            break;
        }
        
        if (!checkPort($port)) {
            echo "ℹ️  Port {$port} tidak digunakan\n";
            break;
        }
        
        $pids = getPIDFromPort($port);
        
        if (empty($pids)) {
            echo "⚠️  Tidak dapat menemukan PID untuk port {$port}\n";
            break;
        }
        
        echo "\nProses yang akan dihentikan:\n";
        foreach ($pids as $pid) {
            $processOutput = [];
            exec("tasklist /FI \"PID eq {$pid}\" /FO CSV", $processOutput);
            if (!empty($processOutput[1])) {
                $processInfo = str_getcsv($processOutput[1]);
                if (!empty($processInfo[0])) {
                    echo "   - PID {$pid}: {$processInfo[0]}\n";
                }
            }
        }
        
        echo "\nLanjutkan? (y/n): ";
        $handle = fopen("php://stdin", "r");
        $confirm = trim(strtolower(fgets($handle)));
        fclose($handle);
        
        if ($confirm !== 'y' && $confirm !== 'yes') {
            echo "❌ Dibatalkan.\n";
            break;
        }
        
        foreach ($pids as $pid) {
            echo "\nMenghentikan PID {$pid}...\n";
            exec("taskkill /F /PID {$pid} 2>&1", $killOutput, $killReturnVar);
            if ($killReturnVar === 0) {
                echo "   ✓ PID {$pid} berhasil dihentikan\n";
            } else {
                echo "   ⚠️  Gagal menghentikan PID {$pid}\n";
                echo "      Mungkin memerlukan hak Administrator\n";
            }
        }
        break;
        
    case '4':
        echo "🛑 Menghentikan Apache Service...\n";
        echo "----------------------------------------\n";
        
        $services = ['Apache2.4', 'Apache', 'Apache2'];
        
        foreach ($services as $service) {
            echo "Mencoba stop service: {$service}...\n";
            exec("net stop \"{$service}\" 2>&1", $output, $returnVar);
            
            if ($returnVar === 0) {
                echo "   ✓ Service {$service} berhasil dihentikan\n";
            } else {
                // Cek apakah service ada
                exec("sc query \"{$service}\" 2>&1", $queryOutput, $queryReturn);
                if ($queryReturn === 0) {
                    echo "   ⚠️  Gagal menghentikan service {$service}\n";
                    echo "      Mungkin memerlukan hak Administrator\n";
                } else {
                    echo "   ℹ️  Service {$service} tidak ditemukan\n";
                }
            }
        }
        
        echo "\n✅ Selesai!\n";
        echo "\nLangkah selanjutnya:\n";
        echo "1. Buka XAMPP Control Panel\n";
        echo "2. Klik Start pada Apache\n";
        break;
        
    case '5':
        echo "🚀 Menjalankan semua perbaikan...\n";
        echo "========================================\n\n";
        
        // 1. Stop httpd.exe
        echo "1️⃣  Menghentikan proses httpd.exe...\n";
        echo "----------------------------------------\n";
        killProcess('httpd.exe');
        echo "\n";
        
        // 2. Stop Apache Service
        echo "2️⃣  Menghentikan Apache Service...\n";
        echo "----------------------------------------\n";
        $services = ['Apache2.4', 'Apache', 'Apache2'];
        foreach ($services as $service) {
            exec("net stop \"{$service}\" 2>&1", $output, $returnVar);
            if ($returnVar === 0) {
                echo "   ✓ Service {$service} berhasil dihentikan\n";
            }
        }
        echo "\n";
        
        // 3. Cek port
        echo "3️⃣  Mengecek port yang digunakan...\n";
        echo "----------------------------------------\n";
        $ports = [80, 443, 8080];
        $usedPorts = [];
        
        foreach ($ports as $port) {
            if (checkPort($port)) {
                echo "   ⚠️  Port {$port} sedang digunakan\n";
                $usedPorts[] = $port;
            } else {
                echo "   ✓ Port {$port} tersedia\n";
            }
        }
        echo "\n";
        
        // 4. Rekomendasi
        echo "4️⃣  Rekomendasi:\n";
        echo "----------------------------------------\n";
        if (empty($usedPorts)) {
            echo "   ✅ Semua port tersedia!\n";
            echo "   Anda bisa start Apache dari XAMPP Control Panel\n";
        } else {
            echo "   ⚠️  Port berikut masih digunakan: " . implode(', ', $usedPorts) . "\n";
            echo "   Opsi:\n";
            echo "   1. Kill proses yang menggunakan port tersebut (pilih opsi 3)\n";
            echo "   2. Ubah port Apache di httpd.conf\n";
            echo "   3. Stop aplikasi yang menggunakan port tersebut\n";
        }
        echo "\n";
        
        echo "========================================\n";
        echo "  ✅ PERBAIKAN SELESAI!\n";
        echo "========================================\n\n";
        echo "📝 Langkah selanjutnya:\n";
        echo "   1. Buka XAMPP Control Panel\n";
        echo "   2. Klik Start pada Apache\n";
        echo "   3. Jika masih error, coba restart komputer\n";
        echo "\n";
        break;
        
    case '6':
        echo "Keluar...\n";
        exit(0);
        
    default:
        echo "❌ Pilihan tidak valid!\n";
        exit(1);
}

echo "\n";

