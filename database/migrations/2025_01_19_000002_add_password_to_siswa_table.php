<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('siswa', function (Blueprint $table) {
            if (!Schema::hasColumn('siswa', 'password')) {
                $table->string('password')->nullable()->after('nis');
            }
            if (!Schema::hasColumn('siswa', 'username')) {
                $table->string('username')->nullable()->after('password');
            }
        });

        // Set default password for existing students using their NIS
        DB::table('siswa')->whereNull('password')->orderBy('id_siswa')->chunk(100, function ($students) {
            foreach ($students as $student) {
                $password = $student->nis ?: 'siswa123';
                DB::table('siswa')
                    ->where('id_siswa', $student->id_siswa)
                    ->update([
                        'password' => Hash::make($password),
                        'username' => $student->nis ?: 'siswa' . $student->id_siswa
                    ]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('siswa', function (Blueprint $table) {
            $table->dropColumn(['password', 'username']);
        });
    }
};

