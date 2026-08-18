<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

use Illuminate\Support\Facades\DB;

$jenis = DB::table('tb_mapel')->select('jenis_mapel')->distinct()->get();
echo "Distinct jenis_mapel in tb_mapel:\n";
foreach ($jenis as $j) {
    echo $j->jenis_mapel . "\n";
}
