<?php 
// app/Imports/YourModel.php

namespace App\Imports;

use Illuminate\Database\Eloquent\Model;

class YourAbsen extends Model
{
    // Definisi model Anda
    protected $table = "tb_absensi";  // sesuai nama dengan nama table
    protected $fillable = [
        'nis',
        'sakit',
        'izin',
        'alpha',
        // tambahkan kolom-kolom lain yang ingin Anda isi menggunakan mass assignment
    ];
}

?>