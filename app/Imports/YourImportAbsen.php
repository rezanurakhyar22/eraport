<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToModel;
use Illuminate\Database\Eloquent\Model;


class YourImportAbsen implements ToModel
{
    /**
    * @param Collection $collection
    */
    public function model(array $row): Model
    {
        return new YourAbsen([
        'nis' => $row[0],
        'sakit' => $row[3],
        'izin' => $row[4],
        'alpha' => $row[5],
        
       // Sesuaikan dengan kolom yang diinginkan
            // ... tambahkan kolom-kolom lain sesuai kebutuhan
        ]);
    }
}
