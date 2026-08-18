<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiwayatKelasSemester extends Model
{
    use HasFactory;

    protected $table = 'tb_riwayat_kelas_semester';
    protected $primaryKey = 'id';

    protected $fillable = [
        'id_siswa',
        'id_kelas',
        'semester',
        'tahun_pelajaran',
        'tanggal_raport',
        'status',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_raport' => 'date',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa', 'id_siswa');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id_kelas');
    }
}

