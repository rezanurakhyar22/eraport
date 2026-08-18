<?php 
// app/Imports/YourModel.php

namespace App\Imports;

use Illuminate\Database\Eloquent\Model;

class YourModel extends Model
{
    // Definisi model Anda
    protected $table = "tb_nilai";  // sesuai nama dengan nama table
    protected $primaryKey = 'id_nilai';
    public $timestamps = true;
    
    protected $fillable = [
        'nis',
        'kelas',
        'semester',
        'program_keahlian',
        'keahlian',
        'tahun_pelajaran',
        'id_mapel',
        'nilai_akhir',
        'ckmin',
        'ckmax',
    ];
}

?>