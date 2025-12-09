<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Sekolah;

class SekolahController extends Controller
{
    /**
     * GET /api/sekolahs
     * Optional query param: q (search by name, school_name, address)
     * Returns JSON: { success: true, data: [...] }
     */
    public function index(Request $request)
    {
        $q = $request->query('q');

        $query = Sekolah::select('id','name','school_name','address','latitude','longitude','radius','wifi_ssid');

        if ($q) {
            $query->where(function($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('school_name', 'like', "%{$q}%")
                    ->orWhere('address', 'like', "%{$q}%")
                    ->orWhere('wifi_ssid', 'like', "%{$q}%");
            });
        }

        // jika ingin pagination, gunakan ->paginate(20) dan ubah response
        $items = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => $items
        ], 200);
    }

    /**
     * GET /api/sekolahs/{id}
     * Return single sekolah by id
     */
    public function show($id)
    {
        $s = Sekolah::select('id','name','school_name','address','latitude','longitude','radius','wifi_ssid')->find($id);

        if (! $s) {
            return response()->json([
                'success' => false,
                'message' => 'Sekolah tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $s
        ], 200);
    }
}
