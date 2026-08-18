<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Http\Request;

// Simulate datanilai logic
$siswaId = 367;

$query = DB::table('tb_nilai')
    ->join('tb_mapel', 'tb_mapel.id_mapel', '=', 'tb_nilai.id_mapel')
    ->leftJoin('kelas', 'kelas.id_kelas', '=', 'tb_nilai.kelas')
    ->leftJoin('tb_walas', 'tb_walas.id_kelas', '=', 'tb_nilai.kelas')
    ->select(
        'tb_nilai.*',
        'tb_mapel.namamapel',
        'tb_mapel.jenis_mapel',
        'tb_mapel.urutan_mapel',
        'kelas.namakelas',
        'tb_walas.namawalas'
    )
    ->where('tb_nilai.nis', $siswaId)
    ->orderByRaw('COALESCE(tb_nilai.kelas, 0) ASC')
    ->orderByRaw('COALESCE(tb_nilai.semester, \'\') ASC')
    ->orderBy('tb_mapel.id_mapel', 'asc');

$mapelnilai = $query->get();

$semuaKelasSiswa = DB::table('tb_nilai')
    ->where('nis', $siswaId)
    ->whereNotNull('kelas')
    ->where('kelas', '!=', '')
    ->select('kelas')
    ->distinct()
    ->pluck('kelas')
    ->filter()
    ->toArray();

$kelasList = collect();
if (!empty($semuaKelasSiswa)) {
    $kelasList = DB::table('kelas')->whereIn('id_kelas', $semuaKelasSiswa)
        ->orderBy('kelas', 'asc')
        ->orderBy('namakelas', 'asc')
        ->get()
        ->keyBy('id_kelas');
}

// Generate the HTML for the table manually to see if it works
$html = "";
if (count($mapelnilai) == 0) {
    $html .= "Belum Ada Data Nilai Yang Tersedia.\n";
} else {
    foreach ($mapelnilai as $row) {
        $row = (object) $row;
        $kelasId = $row->kelas ?? null;
        $kelasData = null;
        if ($kelasId && isset($kelasList) && is_object($kelasList) && method_exists($kelasList, 'get')) {
            $kelasData = $kelasList->get($kelasId);
        }
        $namaKelas = $kelasData ? $kelasData->namakelas : ($kelasId ? 'Kelas ' . $kelasId : '-');
        
        $html .= "- Mapel: " . ($row->namamapel ?? '-') . " | Kelas: " . $namaKelas . " | Nilai: " . ($row->nilai_akhir ?? '-') . "\n";
    }
}

echo "Simulated view output:\n";
echo $html;
