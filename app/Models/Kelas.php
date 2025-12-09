<?php
// app/Models/Kelas.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    protected $table = 'kelas';
    protected $fillable = ['nama_kelas','angkatan','singkatan','jurusan_id'];

    public function siswa()
    {
        return $this->hasMany(\App\Models\Siswa::class, 'kelas_id');
    }
    public function jurusan()
    {
        return $this->belongsTo(\App\Models\Jurusan::class, 'jurusan_id');
    }
    public function jadwals()
{
    return $this->hasMany(\App\Models\Jadwal::class);
}
}
