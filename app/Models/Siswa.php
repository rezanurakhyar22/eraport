<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    use HasFactory;
    protected $primaryKey = 'id_siswa';
    protected $table = "siswa";  
    protected $fillable = [
        'id_siswa',
        'nis',
        'nama',
        'kelas',
        'fase',
        'keahlian',
        'semester',
        'program_keahlian',
        'tahun_pelajaran',
        'tanggal_raport',
        'username',
        'password',
        'updated_at',
        'created_at'
    ];

    protected $hidden = [
        'password',
    ];
}
