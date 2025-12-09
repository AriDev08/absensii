@extends('layouts.app')

@section('content')
<div class="container p-4">
    <h2>Edit Jadwal</h2>

    @if($errors->any())
      <div class="alert alert-danger">
        <ul>
          @foreach($errors->all() as $err) <li>{{ $err }}</li> @endforeach
        </ul>
      </div>
    @endif

    <form action="{{ route('jadwal.update', $jadwal->id) }}" method="POST">
      @csrf
      @method('PUT')

      <div class="mb-2">
        <label>Kelas</label>
        <select name="kelas_id" required>
            @foreach($kelasOptions as $k)
              <option value="{{ $k->id }}" @selected(old('kelas_id', $jadwal->kelas_id) == $k->id)>{{ $k->nama_kelas }}</option>
            @endforeach
        </select>
      </div>

      <div class="mb-2">
        <label>Hari</label>
        <select name="hari" required>
          @foreach(['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $h)
            <option value="{{ $h }}" @selected(old('hari', $jadwal->hari) == $h)>{{ $h }}</option>
          @endforeach
        </select>
      </div>

      <div class="mb-2">
        <label>Periode</label>
        <input type="number" name="periode" value="{{ old('periode', $jadwal->periode) }}">
      </div>

      <div class="mb-2">
        <label>Jenis</label>
        <select name="jenis" required>
          <option value="pelajaran" @selected(old('jenis', $jadwal->jenis) == 'pelajaran')>Pelajaran</option>
          <option value="istirahat" @selected(old('jenis', $jadwal->jenis) == 'istirahat')>Istirahat</option>
          <option value="pulang" @selected(old('jenis', $jadwal->jenis) == 'pulang')>Pulang</option>
        </select>
      </div>

      <div class="mb-2">
        <label>Mata Pelajaran</label>
        <input type="text" name="mata_pelajaran" value="{{ old('mata_pelajaran', $jadwal->mata_pelajaran) }}">
      </div>

      <div class="mb-2">
        <label>Guru</label>
        <select name="guru_id">
          <option value="">(pilih guru)</option>
          @foreach($gurus as $g)
            <option value="{{ $g->id }}" @selected(old('guru_id', $jadwal->guru_id) == $g->id)>{{ $g->name }}</option>
          @endforeach
        </select>
      </div>

      <div class="mb-2">
        <label>Jam Mulai</label>
        <input type="time" name="jam_mulai" value="{{ old('jam_mulai', $jadwal->jam_mulai ? substr($jadwal->jam_mulai,0,5) : '') }}">
      </div>

      <div class="mb-2">
        <label>Jam Selesai</label>
        <input type="time" name="jam_selesai" value="{{ old('jam_selesai', $jadwal->jam_selesai ? substr($jadwal->jam_selesai,0,5) : '') }}">
      </div>

      <div class="mb-2">
        <label>Keterangan</label>
        <input type="text" name="keterangan" value="{{ old('keterangan', $jadwal->keterangan) }}">
      </div>

      <button class="btn btn-primary">Update</button>
      <a href="{{ route('jadwal.index') }}" class="btn btn-secondary">Batal</a>
    </form>
</div>
@endsection
