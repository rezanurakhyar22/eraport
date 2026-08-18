<?php
/**
 * Script Test Akses - E-Rapor
 * 
 * Script ini membantu mendiagnosis masalah akses aplikasi
 * 
 * Cara penggunaan:
 *   1. Akses: http://103.248.199.170:8080/eraportmhs/test_access.php
 *   2. Atau: http://localhost:8080/eraportmhs/test_access.php
 */

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Akses - E-Rapor</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 2px solid #4CAF50; padding-bottom: 10px; }
        .test-item { margin: 15px 0; padding: 10px; border-left: 4px solid #ddd; }
        .success { border-left-color: #4CAF50; background: #f0f8f0; }
        .error { border-left-color: #f44336; background: #fff0f0; }
        .warning { border-left-color: #ff9800; background: #fff8f0; }
        .info { border-left-color: #2196F3; background: #f0f8ff; }
        .label { font-weight: bold; color: #666; }
        .value { color: #333; margin-left: 10px; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 4px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Test Akses - E-Rapor</h1>
        
        <?php
        $tests = [];
        
        // Test 1: PHP Version
        $tests[] = [
            'name' => 'PHP Version',
            'status' => version_compare(PHP_VERSION, '8.0.0', '>=') ? 'success' : 'error',
            'message' => PHP_VERSION,
            'expected' => '>= 8.0.0'
        ];
        
        // Test 2: mod_rewrite
        $mod_rewrite = false;
        if (function_exists('apache_get_modules')) {
            $mod_rewrite = in_array('mod_rewrite', apache_get_modules());
        } else {
            // Cek via .htaccess test
            $mod_rewrite = 'unknown';
        }
        $tests[] = [
            'name' => 'mod_rewrite',
            'status' => $mod_rewrite === true ? 'success' : ($mod_rewrite === 'unknown' ? 'warning' : 'error'),
            'message' => $mod_rewrite === true ? 'Enabled' : ($mod_rewrite === 'unknown' ? 'Cannot check (may be enabled)' : 'Disabled'),
            'expected' => 'Enabled'
        ];
        
        // Test 3: File Structure
        $public_index = file_exists(__DIR__ . '/public/index.php');
        $root_htaccess = file_exists(__DIR__ . '/.htaccess');
        $public_htaccess = file_exists(__DIR__ . '/public/.htaccess');
        
        $tests[] = [
            'name' => 'File Structure',
            'status' => ($public_index && $root_htaccess && $public_htaccess) ? 'success' : 'error',
            'message' => sprintf(
                'public/index.php: %s, .htaccess (root): %s, .htaccess (public): %s',
                $public_index ? '✓' : '✗',
                $root_htaccess ? '✓' : '✗',
                $public_htaccess ? '✓' : '✗'
            ),
            'expected' => 'All files exist'
        ];
        
        // Test 4: Laravel Files
        $vendor = file_exists(__DIR__ . '/vendor/autoload.php');
        $bootstrap = file_exists(__DIR__ . '/bootstrap/app.php');
        $env = file_exists(__DIR__ . '/.env');
        
        $tests[] = [
            'name' => 'Laravel Files',
            'status' => ($vendor && $bootstrap) ? 'success' : 'error',
            'message' => sprintf(
                'vendor/autoload.php: %s, bootstrap/app.php: %s, .env: %s',
                $vendor ? '✓' : '✗',
                $bootstrap ? '✓' : '✗',
                $env ? '✓' : '✗'
            ),
            'expected' => 'All required files exist'
        ];
        
        // Test 5: Permissions (if on Linux)
        if (function_exists('is_writable')) {
            $storage_writable = is_writable(__DIR__ . '/storage');
            $cache_writable = is_writable(__DIR__ . '/bootstrap/cache');
            
            $tests[] = [
                'name' => 'Directory Permissions',
                'status' => ($storage_writable && $cache_writable) ? 'success' : 'warning',
                'message' => sprintf(
                    'storage: %s, bootstrap/cache: %s',
                    $storage_writable ? 'Writable' : 'Not writable',
                    $cache_writable ? 'Writable' : 'Not writable'
                ),
                'expected' => 'Writable'
            ];
        }
        
        // Test 6: Server Info
        $server_software = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';
        $document_root = $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown';
        $script_name = $_SERVER['SCRIPT_NAME'] ?? 'Unknown';
        $request_uri = $_SERVER['REQUEST_URI'] ?? 'Unknown';
        
        $tests[] = [
            'name' => 'Server Information',
            'status' => 'info',
            'message' => sprintf(
                "Server: %s<br>Document Root: %s<br>Script: %s<br>Request URI: %s",
                htmlspecialchars($server_software),
                htmlspecialchars($document_root),
                htmlspecialchars($script_name),
                htmlspecialchars($request_uri)
            ),
            'expected' => 'Server info'
        ];
        
        // Test 7: .env Check
        if ($env) {
            $env_content = file_get_contents(__DIR__ . '/.env');
            $has_app_url = strpos($env_content, 'APP_URL') !== false;
            $tests[] = [
                'name' => '.env Configuration',
                'status' => $has_app_url ? 'success' : 'warning',
                'message' => $has_app_url ? 'APP_URL found' : 'APP_URL not found',
                'expected' => 'APP_URL configured'
            ];
        }
        
        // Display Tests
        foreach ($tests as $test) {
            $icon = $test['status'] === 'success' ? '✅' : ($test['status'] === 'error' ? '❌' : ($test['status'] === 'warning' ? '⚠️' : 'ℹ️'));
            echo "<div class='test-item {$test['status']}'>";
            echo "<div class='label'>{$icon} {$test['name']}</div>";
            echo "<div class='value'>{$test['message']}</div>";
            if (isset($test['expected'])) {
                echo "<div style='color: #999; font-size: 0.9em; margin-top: 5px;'>Expected: {$test['expected']}</div>";
            }
            echo "</div>";
        }
        ?>
        
        <div class="test-item info">
            <div class="label">📋 Next Steps</div>
            <div class="value">
                <ol>
                    <li>Jika semua test <strong>success</strong>, coba akses: <a href="/eraportmhs/" target="_blank">/eraportmhs/</a></li>
                    <li>Jika ada <strong>error</strong>, perbaiki sesuai pesan di atas</li>
                    <li>Cek Apache error log: <code>C:\xampp\apache\logs\error.log</code></li>
                    <li>Cek Laravel log: <code>storage\logs\laravel.log</code></li>
                </ol>
            </div>
        </div>
        
        <div class="test-item info">
            <div class="label">🔗 Test URLs</div>
            <div class="value">
                <ul>
                    <li><a href="/eraportmhs/" target="_blank">/eraportmhs/</a> (Root)</li>
                    <li><a href="/eraportmhs/public/" target="_blank">/eraportmhs/public/</a> (Direct to public)</li>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>

