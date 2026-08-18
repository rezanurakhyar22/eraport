<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$request = Illuminate\Http\Request::capture();

use App\Models\Siswa;
use Illuminate\Support\Facades\DB;

$siswaId = 367;

// Simulated logic of SiswaNilaiController@siswaNilai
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
echo "Nilai count for Siswa 367: " . $mapelnilai->count() . "\n";

// Absensi
$absensi = DB::table('tb_absensi')->where('nis', $siswaId)->get();
echo "Absensi count for Siswa 367: " . $absensi->count() . "\n";

// Ekskul
$ekskul = DB::table('tb_ekskul')->where('nis', $siswaId)->get();
echo "Ekskul count for Siswa 367: " . $ekskul->count() . "\n";

// Raport Select logic
$riwayatDariNilai = DB::table('tb_nilai')
    ->where('nis', $siswaId)
    ->select('kelas', 'semester')
    ->distinct()
    ->get();
echo "Raport combinations from tb_nilai: " . $riwayatDariNilai->count() . "\n";

// Let's check ledger logic
$ledger = DB::table('tb_nilai')
    ->where('kelas', 3)
    ->where('nis', $siswaId)
    ->get();
echo "Ledger nilai count: " . $ledger->count() . "\n";

// What if 'nis' in tb_absensi is the STRING NIS instead of id_siswa?
$siswa = Siswa::find($siswaId);
$absensiString = DB::table('tb_absensi')->where('nis', $siswa->nis)->get();
echo "Absensi count using string NIS: " . $absensiString->count() . "\n";

$ekskulString = DB::table('tb_ekskul')->where('nis', $siswa->nis)->get();
echo "Ekskul count using string NIS: " . $ekskulString->count() . "\n";

$nilaiString = DB::table('tb_nilai')->where('nis', $siswa->nis)->get();
echo "Nilai count using string NIS: " . $nilaiString->count() . "\n";
