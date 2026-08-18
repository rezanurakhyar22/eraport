<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GuruMapelKelas extends Model
{
    use HasFactory;
    
    protected $table = 'tb_guru_mapel_kelas';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'id_walas',
        'id_mapel',
        'id_kelas',
    ];

    public function walas()
    {
        return $this->belongsTo(Walas::class, 'id_walas', 'id_walas');
    }

    public function mapel()
    {
        return $this->belongsTo(Mapel::class, 'id_mapel', 'id_mapel');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id_kelas');
    }
}

