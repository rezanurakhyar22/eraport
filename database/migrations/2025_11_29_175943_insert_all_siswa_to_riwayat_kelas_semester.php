<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Ambil semua siswa yang memiliki kelas
        $siswaList = DB::table('siswa')
            ->whereNotNull('kelas')
            ->where('kelas', '>', 0)
            ->get();
        
        foreach ($siswaList as $siswa) {
            // Cek apakah sudah ada riwayat aktif untuk siswa ini
            $riwayatAktif = DB::table('tb_riwayat_kelas_semester')
                ->where('id_siswa', $siswa->id_siswa)
                ->where('status', 'aktif')
                ->first();
            
            if (!$riwayatAktif) {
                // Jika belum ada riwayat aktif, buat baru
                // Cek apakah ada riwayat dengan kelas dan semester yang sama (tapi status selesai)
                $riwayatSelesai = DB::table('tb_riwayat_kelas_semester')
                    ->where('id_siswa', $siswa->id_siswa)
                    ->where('id_kelas', $siswa->kelas)
                    ->where('semester', $siswa->semester ?? 'Ganjil')
                    ->where('status', 'selesai')
                    ->first();
                
                if ($riwayatSelesai) {
                    // Jika ada riwayat selesai dengan kelas/semester yang sama, ubah statusnya menjadi aktif
                    DB::table('tb_riwayat_kelas_semester')
                        ->where('id', $riwayatSelesai->id)
                        ->update([
                            'status' => 'aktif',
                            'updated_at' => now()
                        ]);
                } else {
                    // Jika tidak ada riwayat sama sekali, buat baru dengan status aktif
                    DB::table('tb_riwayat_kelas_semester')->insert([
                        'id_siswa' => $siswa->id_siswa,
                        'id_kelas' => $siswa->kelas,
                        'semester' => $siswa->semester ?? 'Ganjil',
                        'tahun_pelajaran' => $siswa->tahun_pelajaran ?? null,
                        'tanggal_raport' => $siswa->tanggal_raport ?? null,
                        'status' => 'aktif',
                        'keterangan' => 'Data awal dari migration',
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                }
            } else {
                // Jika sudah ada riwayat aktif, pastikan kelas dan semester sesuai dengan data siswa saat ini
                if ($riwayatAktif->id_kelas != $siswa->kelas || 
                    $riwayatAktif->semester != ($siswa->semester ?? 'Ganjil')) {
                    // Jika kelas/semester berbeda, tutup riwayat lama dan buat baru
                    DB::table('tb_riwayat_kelas_semester')
                        ->where('id', $riwayatAktif->id)
                        ->update([
                            'status' => 'selesai',
                            'updated_at' => now()
                        ]);
                    
                    // Buat riwayat baru dengan kelas/semester saat ini
                    DB::table('tb_riwayat_kelas_semester')->insert([
                        'id_siswa' => $siswa->id_siswa,
                        'id_kelas' => $siswa->kelas,
                        'semester' => $siswa->semester ?? 'Ganjil',
                        'tahun_pelajaran' => $siswa->tahun_pelajaran ?? null,
                        'tanggal_raport' => $siswa->tanggal_raport ?? null,
                        'status' => 'aktif',
                        'keterangan' => 'Update dari migration',
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                } else {
                    // Jika kelas/semester sudah sesuai, pastikan status aktif
                    DB::table('tb_riwayat_kelas_semester')
                        ->where('id', $riwayatAktif->id)
                        ->update([
                            'status' => 'aktif',
                            'updated_at' => now()
                        ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Tidak perlu rollback karena ini adalah data seeding
        // Jika ingin rollback, bisa hapus semua riwayat yang dibuat dari migration ini
        // DB::table('tb_riwayat_kelas_semester')
        //     ->where('keterangan', 'like', '%migration%')
        //     ->delete();
    }
};
