<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$request = Illuminate\Http\Request::create('/siswa/nilai', 'GET');
$request->setLaravelSession($app['session']->driver());

use App\Models\Siswa;
use App\Auth\RoleUserProvider;
use Illuminate\Support\Facades\Auth;

$siswa = Siswa::where('nis', '0107484303')->first();
$roleUser = app(RoleUserProvider::class)->mapToRoleUser('siswa', $siswa);
Auth::login($roleUser);

$response = $kernel->handle($request);
echo "Status Code: " . $response->getStatusCode() . "\n";
echo "Content:\n";
$content = $response->getContent();

// Check if her mapel data is in the HTML
if (strpos($content, 'PENDIDIKAN PANCASILA KEWARGANEGARAAN') !== false) {
    echo "MAPEL FOUND IN HTML!\n";
} else {
    echo "MAPEL NOT FOUND IN HTML!\n";
    // Let's dump the first 2000 chars of content
    echo substr($content, 0, 2000);
}

