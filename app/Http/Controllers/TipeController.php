<?php

namespace App\Http\Controllers;

use App\Models\Tipe;
use Illuminate\Http\Request;

class TipeController extends Controller
{
    public function toggleMode()
    {
        $tipe = Tipe::first();
    
        if (! $tipe) {
      
            $tipe = Tipe::create(['mode' => 1]);
        }
    
        $mode = $tipe->mode + 1;
        if ($mode > 2) $mode = 1;
    
        $tipe->mode = $mode;
        $tipe->save();
    
        $tipeLabel = $mode == 1 ? 'masuk' : 'pulang';
    
        return response()->json([
            'success' => true,
            'message' => "Berhasil mengubah mode ke: {$mode}",
            'mode' => $mode,
            'tipe' => $tipeLabel
        ]);
    }
    
}
