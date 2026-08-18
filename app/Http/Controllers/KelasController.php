<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Kelas;
use Illuminate\Support\Facades\Auth;

class KelasController extends Controller
{
    protected $kelas;
    
    public function __construct(Kelas $kelas){
        $this->kelas = $kelas;
    }

    public function index()
    {
        //
        $kelas = $this->kelas->orderBy('kelas', 'asc')
            ->orderBy('namakelas', 'asc')
            ->get();
        return view('kelas.index',compact('kelas'));
    }

    

    
    public function store(Request $request)
    {
        //
        $this->validate($request, [
            'namakelas' => 'required',
            'kelas' => 'required',
        ]);
        $this->kelas->create($request->all());

        return redirect('/kelas')->with('success', 'Data Kelas berhasil disimpan');

    }

    
    public function create()
    {
        return view('kelas.create');
    }

    public function edit($id)
    {
        $kelas = $this->kelas->find($id);
        return view('kelas.edit', compact('kelas'));
    }


    public function update(Request $request, $id)
    {
        $kelas = Kelas::find($id);

        $this->validate($request, [
            'namakelas' => 'required',
            'kelas' => 'required',
        ]);

       
            $kelas->namakelas = $request->input('namakelas');
            $kelas->kelas = $request->input('kelas');
            $kelas->save();
            return redirect("/kelas"); 
    }

   
    public function delete($id)
    {
        $kelas = Kelas::find($id);
        $kelas->delete();
        return redirect("/kelas");
    }
}
