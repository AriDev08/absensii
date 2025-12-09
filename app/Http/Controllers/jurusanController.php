<?php

namespace App\Http\Controllers;

use App\Models\Jurusan;
use Illuminate\Http\Request;

class JurusanController extends Controller
{
    public function index()
    {
        $jurusan = Jurusan::orderBy('nama_jurusan')->paginate(12);
        return view('jurusan.index', compact('jurusan'));
    }

    public function create()
    {
        return view('jurusan.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_jurusan' => 'required|string|max:191|unique:jurusan,nama_jurusan',
            'singkatan'    => 'nullable|string|max:50',
        ]);

        Jurusan::create($data);
        return redirect()->route('jurusan.index')->with('success','Jurusan berhasil ditambahkan.');
    }

    public function show(Jurusan $jurusan)
    {
        return view('jurusan.show', compact('jurusan'));
    }

    public function edit(Jurusan $jurusan)
    {
        return view('jurusan.edit', compact('jurusan'));
    }

    public function update(Request $request, Jurusan $jurusan)
    {
        $data = $request->validate([
            'nama_jurusan' => 'required|string|max:191|unique:jurusan,nama_jurusan,'.$jurusan->id,
            'singkatan'    => 'nullable|string|max:50',
        ]);

        $jurusan->update($data);
        return redirect()->route('jurusan.index')->with('success','Jurusan berhasil diperbarui.');
    }

    public function destroy(Jurusan $jurusan)
    {
        $jurusan->delete();
        return redirect()->route('jurusan.index')->with('success','Jurusan berhasil dihapus.');
    }

    // Bulk delete untuk feature opsional
    public function bulkDelete(Request $request)
    {
        $ids = $request->input('selected', []);
        if (!is_array($ids) || empty($ids)) {
            return response()->json(['error' => 'No ids provided'], 422);
        }

        Jurusan::whereIn('id', $ids)->delete();
        return response()->json(['deleted' => count($ids)]);
    }
}
