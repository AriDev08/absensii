<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Jadwal extends Model
{
    use HasFactory;

    protected $fillable = [
        'kelas_id',
        'hari',
        'periode',
        'jenis',
        'mata_pelajaran',
        'guru_id',
        'jam_mulai',
        'jam_selesai',
        'keterangan',
    ];

    public function kelas()
    {
        return $this->belongsTo(\App\Models\Kelas::class);
    }

    public function guru()
    {
        return $this->belongsTo(\App\Models\User::class, 'guru_id');
    }
}
