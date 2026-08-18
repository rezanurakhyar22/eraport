<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Nilai extends Model
{
    use HasFactory;
    protected $primaryKey = 'id_nilai';
    protected $table = "tb_nilai";  // sesuai nama dengan nama table
    protected $fillable = [
        'id_nilai',
        'nis',
        'kelas',
        'semester',
        'nilai_akhir',
        'ckmin',
        'ckmax',
        'id_mapel',
        'program_keahlian',
        'keahlian',
        'tahun_pelajaran',
        'updated_at',
        'created_at'
    ];
}
