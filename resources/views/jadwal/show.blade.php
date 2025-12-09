@extends('layouts.app')

@section('content')
<div class="container p-4">
    <h2>Detail Jadwal</h2>

    <p><strong>Kelas:</strong> {{ $jadwal->kelas->nama_kelas ?? '-' }}</p>
    <p><strong>Hari:</strong> {{ $jadwal->hari ?? '-' }}</p>
    <p><strong>Periode:</strong> {{ $jadwal->periode ?? '-' }}</p>
    <p><strong>Jenis:</strong> {{ $jadwal->jenis }}</p>
    <p><strong>Jam:</strong> {{ $jadwal->jam_mulai ? substr($jadwal->jam_mulai,0,5) : '-' }} - {{ $jadwal->jam_selesai ? substr($jadwal->jam_selesai,0,5) : '-' }}</p>
    <p><strong>Mata Pelajaran:</strong> {{ $jadwal->mata_pelajaran ?? '-' }}</p>
    <p><strong>Guru:</strong> {{ $jadwal->guru->name ?? '-' }}</p>
    <p><strong>Keterangan:</strong> {{ $jadwal->keterangan ?? '-' }}</p>

    <a href="{{ route('jadwal.index') }}" class="btn btn-secondary">Kembali</a>
    <a href="{{ route('jadwal.edit', $jadwal->id) }}" class="btn btn-primary">Edit</a>
</div>
@endsection
