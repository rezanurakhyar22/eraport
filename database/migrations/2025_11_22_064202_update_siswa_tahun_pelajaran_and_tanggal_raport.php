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
        // Update semua data siswa: tahun_pelajaran menjadi "2024/2025" dan tanggal_raport menjadi "2025-12-19"
        DB::table('siswa')->update([
            'tahun_pelajaran' => '2024/2025',
            'tanggal_raport' => '2025-12-19'
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reset tahun_pelajaran dan tanggal_raport menjadi null
        DB::table('siswa')->update([
            'tahun_pelajaran' => null,
            'tanggal_raport' => null
        ]);
    }
};
