<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$request = Illuminate\Http\Request::capture();
$response = $kernel->handle($request);

use App\Models\Siswa;
use Illuminate\Support\Facades\DB;

$siswa = Siswa::where('nama', 'like', '%Yuhyi%')->first();
echo "Siswa: " . $siswa->nama . " (ID: " . $siswa->id_siswa . ", NIS: " . $siswa->nis . ")\n";

$siswaId = $siswa->id_siswa;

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
echo "SiswaNilai (with id_siswa) Count: " . $mapelnilai->count() . "\n";

$query2 = DB::table('tb_nilai')->where('tb_nilai.nis', $siswa->nis);
echo "SiswaNilai (with NIS string) Count: " . $query2->count() . "\n";

$queryAbsen = DB::table('tb_absensi')->where('nis', $siswaId)->orWhere('nis', $siswa->nis)->get();
echo "Absensi Count: " . $queryAbsen->count() . "\n";

$queryEkskul = DB::table('tb_ekskul')->where('nis', $siswaId)->orWhere('nis', $siswa->nis)->get();
echo "Ekskul Count: " . $queryEkskul->count() . "\n";
