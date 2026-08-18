<?php
/**
 * Test mod_rewrite dan routing
 */
echo "<h1>Test Rewrite</h1>";
echo "<p>PHP Version: " . PHP_VERSION . "</p>";

if (function_exists('apache_get_modules')) {
    $modules = apache_get_modules();
    echo "<p>mod_rewrite: " . (in_array('mod_rewrite', $modules) ? 'Enabled' : 'Disabled') . "</p>";
    echo "<p>All modules: " . implode(', ', $modules) . "</p>";
} else {
    echo "<p>Cannot check Apache modules</p>";
}

echo "<h2>Server Info</h2>";
echo "<pre>";
echo "REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? 'N/A') . "\n";
echo "SCRIPT_NAME: " . ($_SERVER['SCRIPT_NAME'] ?? 'N/A') . "\n";
echo "DOCUMENT_ROOT: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'N/A') . "\n";
echo "SCRIPT_FILENAME: " . ($_SERVER['SCRIPT_FILENAME'] ?? 'N/A') . "\n";
echo "</pre>";

echo "<h2>Test Links</h2>";
echo "<ul>";
echo "<li><a href='/eraportmhs/'>/eraportmhs/</a></li>";
echo "<li><a href='/eraportmhs/public/'>/eraportmhs/public/</a></li>";
echo "<li><a href='/eraportmhs/test_access.php'>test_access.php</a></li>";
echo "</ul>";
?>

