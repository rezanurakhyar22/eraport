<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Walas extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;
    protected $primaryKey = 'id_walas';
    protected $table = "tb_walas";  // sesuai nama dengan nama table
    protected $fillable = [
        'id_walas',
        'username',
        'namawalas',
        'nuptk',
        'id_kelas',
        'id_mapel',
        'password',
        'updated_at',
        'created_at'
    ];
}
