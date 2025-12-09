<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    protected $table = 'siswas';
    protected $fillable = [
        'nis',
        'nama',
        'kelas_id',
        'absen',
        'jurusan_id',
        'nokartu',
    ];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function jurusan()
    {
        return $this->belongsTo(Jurusan::class, 'jurusan_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // relasi utama (sudah ada)
    public function absensi()
    {
        return $this->hasMany(\App\Models\Absensi::class, 'siswa_id');
    }

    // alias supaya kode lain yang memanggil 'absensis' tetap kompatibel
    public function absensis()
    {
        return $this->absensi();
    }
    public function violations()
{
    return $this->hasMany(\App\Models\Violation::class);
}

// helper: total poin
public function total_points()
{
    // jika mau query cepat: $this->violations()->sum('points')
    return $this->violations()->sum('points');
}
}
