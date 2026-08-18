<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ekskul extends Model
{
    use HasFactory;

    protected $table = 'tb_ekskul';
    protected $primaryKey = 'id_ekskul';
    
    protected $fillable = [
        'nis',
        'kelas',
        'semester',
        'namaekskul',
        'ket',
        'namaekskul2',
        'ket2',
        'namaekskul3',
        'ket3',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'nis', 'id_siswa');
    }
}

