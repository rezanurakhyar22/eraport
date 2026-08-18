<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    use HasFactory;

    protected $table = 'tb_absensi';
    protected $primaryKey = 'id_absensi';
    
    protected $fillable = [
        'nis',
        'kelas',
        'semester',
        'sakit',
        'alpha',
        'izin',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'nis', 'id_siswa');
    }
}

