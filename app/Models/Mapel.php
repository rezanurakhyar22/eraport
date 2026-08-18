<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Mapel extends Model
{
    use HasFactory;
    protected $primaryKey = 'id_mapel';
    protected $table = "tb_mapel";  // sesuai nama dengan nama table
    protected $fillable = [
        'namamapel',
        'jenis_mapel',
        'urutan_mapel',
        'updated_at',
        'created_at'
    ];
}
