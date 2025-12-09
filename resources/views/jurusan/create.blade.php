@extends('layouts.app')

@section('title', 'Input Jurusan')
@section('subtitle', 'Tambahkan jurusan baru')

@section('content')
<div class="max-w-4xl mx-auto">
  <style>
    .card-bg.force-theme,
    .card-bg.force-theme .force-bg,
    .card-bg.force-theme table thead,
    .card-bg.force-theme table tbody { background-color: #ffffff !important; color: #111827 !important; }
    .card-bg.force-theme .force-border { border-color: #e5e7eb !important; }
    .dark .card-bg.force-theme, .dark .card-bg.force-theme .force-bg, .dark .card-bg.force-theme table thead { background-color: #374151 !important; color: #e5e7eb !important; }
    .dark .card-bg.force-theme table tbody { background-color: #1f2937 !important; }
    .dark .card-bg.force-theme .force-border { border-color: #4b5563 !important; }
  </style>

  @if(session('success'))
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        Swal.fire({ icon: 'success', title: 'Berhasil!', text: '{{ session("success") }}', timer: 1800, showConfirmButton: false });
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

  <div class="card-bg force-theme p-6 rounded-lg shadow-sm bg-white dark:bg-gray-700">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-200">Form Input Jurusan</h3>
        <p class="text-sm text-gray-500 dark:text-gray-400">Masukkan nama jurusan dan singkatannya</p>
      </div>
      <div>
        <a href="{{ route('jurusan.index') }}" class="px-3 py-2 border rounded text-sm force-border force-bg">Kembali ke Daftar</a>
      </div>
    </div>

    <form action="{{ route('jurusan.store') }}" method="POST" class="space-y-4">
      @csrf

      <div>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Nama Jurusan</label>
        <input
          type="text"
          name="nama_jurusan"
          value="{{ old('nama_jurusan') }}"
          placeholder="Contoh: Teknik Komputer Jaringan"
          class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg"
          maxlength="191"
          required
          autocomplete="off"
        >
        @error('nama_jurusan') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Singkatan (opsional)</label>
        <input
          type="text"
          name="singkatan"
          value="{{ old('singkatan') }}"
          placeholder="Contoh: TKJ"
          class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg"
          maxlength="50"
          autocomplete="off"
        >
        @error('singkatan') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
      </div>

      <div class="flex items-center justify-between pt-4">
        <div class="text-sm text-gray-500 dark:text-gray-400">
          <span class="font-medium">Catatan:</span> Nama jurusan harus unik.
        </div>

        <div class="flex items-center gap-3">
          <button type="submit" class="inline-flex items-center gap-2 bg-indigo-600 text-white px-4 py-2 rounded">
            Simpan
          </button>
          <button type="reset" class="text-sm px-3 py-2 border rounded force-border force-bg">Reset</button>
        </div>
      </div>
    </form>
  </div>
</div>
@endsection
