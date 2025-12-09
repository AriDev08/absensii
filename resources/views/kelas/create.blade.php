{{-- resources/views/kelas/create.blade.php --}}
@extends('layouts.app')

@section('title','Tambah Kelas')
@section('subtitle','Tambahkan kelas baru')

@section('content')
<div class="max-w-6xl mx-auto">
  {{-- FORCE STYLE: pastikan light = putih, dark = gray-700
      - Ini sengaja pakai !important supaya tidak tertimpa lagi.
      - Setelah semuanya OK, kita bisa bersihkan bagian ini. --}}
  <style>
    /* default (light) */
    .card-bg.force-theme,
    .card-bg.force-theme .force-bg,
    .card-bg.force-theme table thead,
    .card-bg.force-theme table tbody {
      background-color: #ffffff !important;
      color: #111827 !important;
    }
    .card-bg.force-theme .force-border {
      border-color: #e5e7eb !important;
    }

    /* dark mode */
    .dark .card-bg.force-theme,
    .dark .card-bg.force-theme .force-bg,
    .dark .card-bg.force-theme table thead {
      background-color: #374151 !important; /* gray-700 */
      color: #e5e7eb !important; /* text for dark */
    }
    .dark .card-bg.force-theme table tbody {
      background-color: #1f2937 !important; /* gray-800 for rows area */
    }
    .dark .card-bg.force-theme .force-border {
      border-color: #4b5563 !important; /* darker border in dark */
    }
  </style>

  <div class="card-bg force-theme p-6 rounded-lg shadow-sm bg-white dark:bg-gray-700">
    @if(session('success'))
      <script>
        document.addEventListener('DOMContentLoaded', () => {
          Swal.fire({ icon: 'success', title: 'Berhasil!', text: '{{ session("success") }}', timer: 1500, showConfirmButton: false });
        });
      </script>
    @endif

    @if(session('error'))
      <script>
        document.addEventListener('DOMContentLoaded', () => {
          Swal.fire({ icon: 'error', title: 'Gagal!', text: '{{ session("error") }}' });
        });
      </script>
    @endif

    <h3 class="text-lg font-semibold mb-4 text-gray-900 dark:text-gray-500">Form Input Kelas</h3>

    <form action="{{ route('kelas.store') }}" method="POST" class="space-y-4">
      @csrf

      <div>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Nama Kelas</label>
        <input
          type="text"
          name="nama_kelas"
          value="{{ old('nama_kelas') }}"
          class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg"
          required
        >
        @error('nama_kelas')
          <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Angkatan</label>
          <select name="angkatan" class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg">
            <option value="">{{ __('Pilih angkatan (opsional)') }}</option>
            <option value="X" {{ old('angkatan') === 'X' ? 'selected' : '' }}>X</option>
            <option value="XI" {{ old('angkatan') === 'XI' ? 'selected' : '' }}>XI</option>
            <option value="XII" {{ old('angkatan') === 'XII' ? 'selected' : '' }}>XII</option>
          </select>
          @error('angkatan')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
          @enderror
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Singkatan</label>
          <input
            type="text"
            name="singkatan"
            value="{{ old('singkatan') }}"
            class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg"
          >
          @error('singkatan')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
          @enderror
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

      <div class="flex justify-between items-center pt-4">
        <a href="{{ route('kelas.index') }}" class="px-3 py-2 border rounded text-sm force-border force-bg">Batal</a>
        <button type="submit" class="inline-flex items-center gap-2 bg-indigo-600 text-white px-4 py-2 rounded">Simpan</button>
      </div>
      


      
    </form>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    // jika pernah force light sebelumnya, hapus nilai theme di localStorage agar toggle normal
    try { if (localStorage.getItem('theme') === 'light') localStorage.removeItem('theme'); } catch(e){}
  });
</script>
@endsection
