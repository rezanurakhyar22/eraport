<?php 
// app/Imports/YourModel.php

namespace App\Imports;

use Illuminate\Database\Eloquent\Model;

class YourEkskul extends Model
{
    // Definisi model Anda
    protected $table = "tb_ekskul";  // sesuai nama dengan nama table
    protected $fillable = [
        'nis',
        'namaekskul',
        'ket',
        'namaekskul2',
        'ket2',
        'namaekskul3',
        'ket3',
        // tambahkan kolom-kolom lain yang ingin Anda isi menggunakan mass assignment
    ];
}

?>