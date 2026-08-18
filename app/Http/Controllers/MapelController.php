<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Mapel;
use Illuminate\Support\Facades\Auth;

class MapelController extends Controller
{
    protected $mapel;
    
    public function __construct(Mapel $mapel){
        $this->mapel = $mapel;
    }

    public function index()
    {
        //
        $mapel = $this->mapel->all();
        return view('mapel.index',compact('mapel'));
    }

    

    
    public function store(Request $request)
    {
        $this->validate($request, [
            'namamapel' => 'required|string|max:225',
            'jenis_mapel' => 'required|string|max:255',
        ]);
      
        $this->mapel->create([
            'namamapel' => $request->input('namamapel'),
            'jenis_mapel' => $request->input('jenis_mapel'),
            'urutan_mapel' => null,
        ]);

        return redirect('/mapel')->with('success', 'Data Mapel berhasil disimpan');

    }

    
    public function create()
    {
        return view('mapel.create');
    }

    public function edit($id)
    {
        $mapel = $this->mapel->find($id);
        if (!$mapel) {
            return redirect('/mapel')->with('error', 'Data mapel tidak ditemukan.');
        }
        return view('mapel.edit', compact('mapel'));
    }


    public function update(Request $request, $id)
    {
        $mapel = Mapel::find($id);
        if (!$mapel) {
            return redirect('/mapel')->with('error', 'Data mapel tidak ditemukan.');
        }

        $this->validate($request, [
            'namamapel' => 'required|string|max:225',
            'jenis_mapel' => 'required|string|max:255',
            'urutan_mapel' => 'nullable|string|max:11',
        ]);

        $mapel->namamapel = $request->input('namamapel');
        $mapel->jenis_mapel = $request->input('jenis_mapel');
        $mapel->urutan_mapel = $request->input('urutan_mapel');
        $mapel->save();
        return redirect("/mapel")->with('success', 'Data Mapel berhasil diupdate'); 
    }

   
    public function delete($id)
    {
        $mapel = Mapel::find($id);
        if (!$mapel) {
            return redirect('/mapel')->with('error', 'Data mapel tidak ditemukan.');
        }
        $mapel->delete();
        return redirect("/mapel")->with('success', 'Data Mapel berhasil dihapus');
    }
}
