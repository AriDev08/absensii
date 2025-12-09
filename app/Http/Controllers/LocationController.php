<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Location;

class LocationController extends Controller
{
    // TAMPILKAN LIST (GET /locations)
    public function index(Request $request)
    {
        $q = $request->query('q');
        $query = Location::query();

        if ($q) {
            $query->where(function($b) use ($q) {
                $b->where('name', 'like', "%{$q}%")
                  ->orWhere('address', 'like', "%{$q}%");
            });
        }

        $locations = $query->latest()->paginate(10);

        return view('locations.index', compact('locations'));
    }

    // TAMPILKAN FORM CREATE (GET /locations/create)
    public function create()
    {
        // Jika kamu memakai modal di index dan tidak punya view create.blade.php,
        // kamu bisa redirect ke index supaya tidak error:
        // return redirect()->route('locations.index');

        // Jika kamu ingin memiliki halaman create terpisah, pastikan ada view locations.create
        return view('locations.create');
    }

    // SIMPAN DATA BARU (POST /locations)
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'      => 'required|string|max:255',
            'address'   => 'required|string',
            'radius'    => 'required|integer|min:1',
            'latitude'  => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        Location::create($validated);

        return redirect()->route('locations.index')->with('success', 'Lokasi berhasil ditambahkan.');
    }

    // TAMPILKAN DETAIL (GET /locations/{id})
    public function show($id)
    {
        $location = Location::findOrFail($id);
        return view('locations.show', compact('location'));
    }

    // TAMPILKAN FORM EDIT (GET /locations/{id}/edit)
    public function edit($id)
    {
        $location = Location::findOrFail($id);
        return view('locations.edit', compact('location'));
    }

    // UPDATE DATA (PUT/PATCH /locations/{id})
    public function update(Request $request, $id)
    {
        $location = Location::findOrFail($id);

        $validated = $request->validate([
            'name'      => 'required|string|max:255',
            'address'   => 'required|string',
            'radius'    => 'required|integer|min:1',
            'latitude'  => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        $location->update($validated);

        return redirect()->route('locations.index')->with('success', 'Lokasi berhasil diperbarui.');
    }

    // HAPUS DATA (DELETE /locations/{id})
    public function destroy($id)
    {
        $location = Location::findOrFail($id);
        $location->delete();

        return redirect()->route('locations.index')->with('success', 'Lokasi berhasil dihapus.');
    }
}
