<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Violation extends Model
{
    protected $fillable = [
        'siswa_id','rule_id','points','reported_by','reported_name','notes','occurred_at'
    ];

    protected $casts = [
        'occurred_at' => 'datetime',

    ];

    public function siswa()
    {
        return $this->belongsTo(\App\Models\Siswa::class);
    }

    public function rule()
    {
        return $this->belongsTo(\App\Models\Rule::class);
    }
}
