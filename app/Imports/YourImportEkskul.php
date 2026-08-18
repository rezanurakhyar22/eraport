<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToModel;
use Illuminate\Database\Eloquent\Model;


class YourImportEkskul implements ToModel
{
    /**
    * @param Collection $collection
    */
    public function model(array $row): Model
    {
        return new YourEkskul([
        'nis' => $row[0],
        'namaekskul' => $row[3],
        'ket' => $row[4],
        'namaekskul2' => $row[5],
        'ket2' => $row[6],
        'namaekskul3' => $row[7],
        'ket3' => $row[8],
       // Sesuaikan dengan kolom yang diinginkan
            // ... tambahkan kolom-kolom lain sesuai kebutuhan
        ]);
    }
}
