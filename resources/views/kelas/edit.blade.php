{{-- resources/views/kelas/edit.blade.php --}}
@extends('layouts.app')

@section('title','Edit Kelas')
@section('subtitle','Perbarui data kelas')

@section('content')
<div class="max-w-4xl mx-auto">
  {{-- SweetAlert success / error --}}
  @if(session('success'))
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        Swal.fire({ icon: 'success', title: 'Berhasil!', text: '{{ session("success") }}', timer: 1600, showConfirmButton: false });
      });
    </script>
  @endif

  @if($errors->any())
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        Swal.fire({ icon: 'error', title: 'Gagal!', text: '{{ $errors->first() }}' });
      });
    </script>
  @endif

  <div class="bg-white rounded-lg shadow p-6">
    <h3 class="text-lg font-semibold mb-4">Form Edit Kelas</h3>

    <form action="{{ route('kelas.update', $kelas->id) }}" method="POST" class="space-y-4">
      @csrf
      @method('PUT')

      <div>
        <label class="block text-sm font-medium text-gray-700">Nama Kelas</label>
        <input type="text" name="nama_kelas" value="{{ old('nama_kelas', $kelas->nama_kelas) }}" class="mt-1 block w-full rounded border-gray-200 shadow-sm p-2" required>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700">Angkatan</label>
          <input type="text" name="angkatan" value="{{ old('angkatan', $kelas->angkatan) }}" class="mt-1 block w-full rounded border-gray-200 shadow-sm p-2" placeholder="contoh: 2024">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Singkatan</label>
          <input type="text" name="singkatan" value="{{ old('singkatan', $kelas->singkatan) }}" class="mt-1 block w-full rounded border-gray-200 shadow-sm p-2" placeholder="contoh: XIPA">
        </div>
      </div>

      <select name="jurusan_id" class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg">
        <option value="">Pilih Jurusan</option>
        @foreach($jurusan as $j)
          <option value="{{ $j->id }}" {{ old('jurusan_id', $kelas->jurusan_id ?? '') == $j->id ? 'selected' : '' }}>
            {{ $j->nama_jurusan }} @if($j->singkatan) — {{ $j->singkatan }} @endif
          </option>
        @endforeach
      </select>
      

      <div class="flex items-center justify-between pt-4">
        <div>
          <a href="{{ route('kelas.index') }}" class="px-3 py-2 border rounded bg-white hover:bg-gray-50 text-sm">Kembali</a>
        </div>

        <div class="flex items-center gap-3">
          <button type="submit" class="inline-flex items-center gap-2 bg-indigo-600 text-white px-4 py-2 rounded">Simpan Perubahan</button>

          <form action="{{ route('kelas.destroy', $kelas->id) }}" method="POST" class="inline-block delete-form">
            @csrf
            @method('DELETE')
            <button type="button" class="px-3 py-2 border rounded text-sm text-red-600 btn-delete">Hapus</button>
          </form>
        </div>
      </div>
    </form>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.btn-delete').forEach(btn => {
      btn.addEventListener('click', function(){
        const form = this.closest('form');
        Swal.fire({
          title: 'Yakin menghapus?',
          text: 'Data kelas akan dihapus secara permanen.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: 'Ya, hapus',
          cancelButtonText: 'Batal'
        }).then(result => {
          if (result.isConfirmed) {
            form.submit();
          }
        });
      });
    });
  });
</script>
@endsection
