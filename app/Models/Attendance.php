<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'siswa_id',
        'date',
        'check_in_time',
        'check_in_lat',
        'check_in_lng',
        'check_in_accuracy',
        'check_out_time',
        'check_out_lat',
        'check_out_lng',
        'check_out_accuracy',
        'status',
        'reason',
        'location_name',
    ];

    protected $dates = [
        'date',
        'check_in_time',
        'check_out_time',
        'created_at',
        'updated_at',
    ];

    public function siswa()
    {
        return $this->belongsTo(\App\Models\Siswa::class);
    }
}
