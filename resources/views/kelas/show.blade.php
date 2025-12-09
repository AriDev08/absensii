{{-- resources/views/kelas/show.blade.php --}}
@extends('layouts.app')

@section('title','Detail Kelas')
@section('subtitle','Lihat rincian lengkap kelas')

@section('content')
<div class="max-w-4xl mx-auto">
  @if(session('success'))
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        Swal.fire({ icon: 'success', title: 'Berhasil!', text: '{{ session("success") }}', timer: 1500, showConfirmButton: false });
      });
    </script>
  @endif

  <div class="bg-white rounded-lg shadow p-6">
    <div class="flex items-start justify-between mb-4">
      <div>
        <h3 class="text-lg font-semibold">Detail Kelas</h3>
        <p class="text-sm text-gray-500">Informasi lengkap untuk kelas ini</p>
      </div>

      <div class="flex items-center gap-2">
        <a href="{{ route('kelas.edit', $kelas->id) }}" class="px-3 py-2 border rounded text-sm">Edit</a>

        <form action="{{ route('kelas.destroy', $kelas->id) }}" method="POST" class="inline-block delete-form">
          @csrf
          @method('DELETE')
          <button type="button" class="px-3 py-2 border rounded text-sm text-red-600 btn-delete">Hapus</button>
        </form>

        <a href="{{ route('kelas.index') }}" class="px-3 py-2 border rounded text-sm">Kembali</a>
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div>
        <label class="block text-xs text-gray-500">Nama Kelas</label>
        <div class="mt-1 text-sm text-gray-700 font-medium">{{ $kelas->nama_kelas }}</div>
      </div>

      <div>
        <label class="block text-xs text-gray-500">Singkatan</label>
        <div class="mt-1 text-sm text-gray-700">{{ $kelas->singkatan ?? '-' }}</div>
      </div>

      <div>
        <label class="block text-xs text-gray-500">Angkatan</label>
        <div class="mt-1 text-sm text-gray-700">{{ $kelas->angkatan ?? '-' }}</div>
      </div>

      <div>
        <label class="block text-xs text-gray-500">Jumlah Siswa</label>
        <div class="mt-1 text-sm text-gray-700">{{ optional($kelas->siswa)->count() ?? '-' }}</div>
      </div>

      {{-- Tambahan: tampilkan relasi Jurusan --}}
      <div>
        <label class="block text-xs text-gray-500">Jurusan</label>
        <div class="mt-1 text-sm text-gray-700">
          @if($kelas->jurusan)
            <a href="{{ route('jurusan.show', $kelas->jurusan->id) }}" class="font-medium hover:underline">
              {{ $kelas->jurusan->nama_jurusan }}
              @if($kelas->jurusan->singkatan) — <span class="text-sm text-gray-500">{{ $kelas->jurusan->singkatan }}</span> @endif
            </a>
          @else
            -
          @endif
        </div>
      </div>

      <div>
        <label class="block text-xs text-gray-500">Dibuat</label>
        <div class="mt-1 text-sm text-gray-700">{{ $kelas->created_at ? $kelas->created_at->format('d M Y H:i') : '-' }}</div>
      </div>

      <div>
        <label class="block text-xs text-gray-500">Terakhir diubah</label>
        <div class="mt-1 text-sm text-gray-700">{{ $kelas->updated_at ? $kelas->updated_at->format('d M Y H:i') : '-' }}</div>
      </div>
    </div>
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
