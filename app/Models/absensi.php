<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    protected $table = 'absensis';

    protected $fillable = [
        'siswa_id','tipe_id','tanggal','status','jam',
        'check_in_time','check_in_lat','check_in_lng','check_in_accuracy',
        'check_out_time','check_out_lat','check_out_lng','check_out_accuracy',
        'location_name','reason'
    ];

    protected $casts = [
        'tanggal' => 'date',
        'check_in_time' => 'datetime',
        'check_out_time' => 'datetime',
        'check_in_lat' => 'float',
        'check_in_lng' => 'float',
        'check_out_lat' => 'float',
        'check_out_lng' => 'float',
    ];

    public function siswa()
    {
        return $this->belongsTo(\App\Models\Siswa::class, 'siswa_id');
    }

    public function tipe()
    {
        return $this->belongsTo(\App\Models\Tipe::class, 'tipe_id');
    }
}
