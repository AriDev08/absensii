<?php

namespace App\Http\Controllers;

use App\Models\Sekolah;
use Illuminate\Http\Request;

class SekolahController extends Controller
{
    public function __construct()
    {
        // $this->middleware('auth'); // aktifkan jika perlu
    }

    public function index(Request $request)
    {
        $sekolahs = Sekolah::select('id','name','school_name','address','latitude','longitude','radius','wifi_ssid')->orderBy('created_at','desc')->get();
        return response()->json(['success' => true, 'data' => $sekolahs], 200);
    }

    public function show($id)
    {
        $s = Sekolah::select('id','name','school_name','address','latitude','longitude','radius','wifi_ssid')->find($id);
        if (!$s) {
            return response()->json(['success' => false, 'message' => 'Sekolah tidak ditemukan'], 404);
        }
        return response()->json(['success' => true, 'data' => $s], 200);
    }

    public function create()
    {
        return view('sekolah.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'school_name' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'radius' => 'required|integer|min:1',
            'wifi_ssid' => 'nullable|string|max:255',
            'wifi_password' => 'nullable|string|max:1000',
        ]);

        if (isset($data['latitude']) && $data['latitude'] === '') $data['latitude'] = null;
        if (isset($data['longitude']) && $data['longitude'] === '') $data['longitude'] = null;
        if (array_key_exists('wifi_password', $data) && $data['wifi_password'] === '') $data['wifi_password'] = null;

        Sekolah::create($data);

        // Redirect biasa (tanpa flash message)
        return redirect()->route('sekolah.index');
    }

    public function edit(Sekolah $sekolah)
    {
        return view('sekolah.edit', compact('sekolah'));
    }

    public function update(Request $request, Sekolah $sekolah)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'school_name' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'radius' => 'required|integer|min:1',
            'wifi_ssid' => 'nullable|string|max:255',
            'wifi_password' => 'nullable|string|max:1000',
        ]);

        if (array_key_exists('wifi_password', $data) && ($data['wifi_password'] === '' || $data['wifi_password'] === null)) {
            $data['wifi_password'] = null;
        }
        if (isset($data['latitude']) && $data['latitude'] === '') $data['latitude'] = null;
        if (isset($data['longitude']) && $data['longitude'] === '') $data['longitude'] = null;

        $sekolah->update($data);

        return redirect()->route('sekolah.index');
    }

    public function destroy(Sekolah $sekolah)
    {
        $sekolah->delete();

        return redirect()->route('sekolah.index');
    }
}
