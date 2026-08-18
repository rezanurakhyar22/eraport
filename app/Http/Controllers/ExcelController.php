<?php

namespace App\Http\Controllers;

use Maatwebsite\Excel\Facades\Excel;
use App\Imports\YourImportClass; // Sesuaikan dengan nama class import Anda
use Illuminate\Http\Request;

class ExcelController extends Controller
{
    public function import(Request $request)
    {
        $file = $request->file('excel_file');

        $data = Excel::import(new YourImportClass, $file);

        return view('your-form-view', compact('data'));
    }

    public function imports()
    {

        return view('your-form-view');
    }
}
