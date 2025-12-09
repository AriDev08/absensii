<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Siswa;

class FaceController extends Controller
{

    public function list()
    {
        $s = Siswa::whereNotNull('face_filename')->get(['id','nama','face_filename']);
        $arr = $s->map(function($i) {
            return [
                'id' => $i->id,
                'name' => $i->nama,
                // expects files at storage/app/public/known_faces/{face_filename}
                'image_url' => asset('storage/known_faces/' . $i->face_filename)
            ];
        })->values();
        return response()->json($arr, 200);
    }
}
