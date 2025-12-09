{{-- resources/views/jadwal/create.blade.php --}}
@extends('layouts.app')

@section('title','Tambah Jadwal')
@section('subtitle','Tambahkan jadwal baru — multi-slot')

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

    /* pastikan slot-row berwarna putih di light mode */
    .card-bg.force-theme .slot-row {
      background-color: #ffffff !important;
      color: #111827 !important;
      border-color: #e5e7eb !important;
    }

    /* buat isi tbody td lebih gelap di light mode (override text-gray-200 yang terlalu terang) */
    .card-bg.force-theme table tbody td {
      color: #374151 !important; /* gray-700 */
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

    /* slot-row di dark mode agar kontras dengan container */
    .dark .card-bg.force-theme .slot-row {
      background-color: #1f2937 !important;
      color: #e5e7eb !important;
      border-color: #4b5563 !important;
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

    <h3 class="text-lg font-semibold mb-4 text-gray-900 dark:text-gray-200">Form Input Jadwal (Multi-slot)</h3>

    @if($errors->any())
      <div class="mb-4 p-3 rounded border border-red-200 bg-red-50">
        <p class="font-medium text-red-700 mb-2">Terjadi kesalahan:</p>
        <ul class="list-disc list-inside text-sm text-red-700">
          @foreach($errors->all() as $err) <li>{{ $err }}</li> @endforeach
        </ul>
      </div>
    @endif

    <form action="{{ route('jadwal.store') }}" method="POST" class="space-y-4">
      @csrf

      <div>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Kelas</label>
        <select name="kelas_id" required class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg">
          <option value="">Pilih kelas</option>
          @foreach($kelasOptions as $k)
            <option value="{{ $k->id }}" {{ old('kelas_id') == $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
          @endforeach
        </select>
        @error('kelas_id')
          <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Hari</label>
        <select name="hari" required class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg">
          @foreach($hariOptions as $h)
            <option value="{{ $h }}" {{ old('hari') == $h ? 'selected' : '' }}>{{ $h }}</option>
          @endforeach
        </select>
        @error('hari')
          <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
      </div>

      <hr class="my-4">

      <div>
        <div class="flex items-center justify-between mb-2">
          <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300">Slot Jadwal</h4>
          <button type="button" id="add-slot" class="inline-flex items-center gap-2 bg-gray-200 dark:bg-gray-600 text-gray-800 dark:text-gray-200 px-3 py-1 rounded text-sm">Tambah Slot</button>
        </div>

        <div id="slot-container" class="space-y-2"></div>
      </div>

      <div class="flex justify-between items-center pt-4">
        <a href="{{ route('jadwal.index') }}" class="px-3 py-2 border rounded text-sm force-border force-bg">Batal</a>
        <button type="submit" class="inline-flex items-center gap-2 bg-indigo-600 text-white px-4 py-2 rounded">Simpan Semua</button>
      </div>
    </form>
  </div>
</div>

{{-- slot template --}}
<template id="slot-template">
  <div class="slot-row border p-4 rounded force-border">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
      <div>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Periode (jam ke)</label>
        <input type="number" name="entries[__idx__][periode]" min="1" class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg" />
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Jenis</label>
        <select name="entries[__idx__][jenis]" class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg" required>
          <option value="pelajaran">Pelajaran</option>
          <option value="istirahat">Istirahat</option>
          <option value="pulang">Pulang</option>
        </select>
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Mata Pelajaran</label>
        <input type="text" name="entries[__idx__][mata_pelajaran]" class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg" />
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Guru</label>
        <select name="entries[__idx__][guru_id]" class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg">
          <option value="">(pilih guru)</option>
          @foreach($gurus as $g)
            <option value="{{ $g->id }}">{{ $g->name }} ({{ $g->email }})</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Jam Mulai</label>
        <input type="time" name="entries[__idx__][jam_mulai]" class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg" />
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Jam Selesai</label>
        <input type="time" name="entries[__idx__][jam_selesai]" class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg" />
      </div>
    </div>

    <div class="mt-3">
      <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Keterangan</label>
      <input type="text" name="entries[__idx__][keterangan]" class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg" />
    </div>

    <div class="mt-3 text-right">
      <button type="button" class="remove-slot inline-flex items-center gap-2 bg-red-600 text-white px-3 py-1 rounded text-sm">Hapus Slot</button>
    </div>
  </div>
</template>

<script>
document.addEventListener('DOMContentLoaded', function(){
  // jika pernah force light sebelumnya, hapus nilai theme di localStorage agar toggle normal
  try { if (localStorage.getItem('theme') === 'light') localStorage.removeItem('theme'); } catch(e){}

  const container = document.getElementById('slot-container');
  const tmpl = document.getElementById('slot-template').innerHTML;
  let idx = 0;

  // old entries dari server (repopulate saat validasi gagal)
  const oldEntries = {!! json_encode(old('entries', [])) !!};

  function addSlot(prefill = {}) {
    let html = tmpl.replace(/__idx__/g, idx);
    container.insertAdjacentHTML('beforeend', html);

    const rows = container.querySelectorAll('.slot-row');
    const row = rows[rows.length - 1];

    // set values jika ada prefill
    try {
      if (prefill.periode !== undefined) row.querySelector(`[name="entries[${idx}][periode]"]`).value = prefill.periode;
      if (prefill.jenis !== undefined) row.querySelector(`[name="entries[${idx}][jenis]"]`).value = prefill.jenis;
      if (prefill.mata_pelajaran !== undefined) row.querySelector(`[name="entries[${idx}][mata_pelajaran]"]`).value = prefill.mata_pelajaran;
      if (prefill.guru_id !== undefined) row.querySelector(`[name="entries[${idx}][guru_id]"]`).value = prefill.guru_id;
      if (prefill.jam_mulai !== undefined) row.querySelector(`[name="entries[${idx}][jam_mulai]"]`).value = prefill.jam_mulai;
      if (prefill.jam_selesai !== undefined) row.querySelector(`[name="entries[${idx}][jam_selesai]"]`).value = prefill.jam_selesai;
      if (prefill.keterangan !== undefined) row.querySelector(`[name="entries[${idx}][keterangan]"]`).value = prefill.keterangan;
    } catch(e) {
      // ignore if some inputs missing
    }

    row.querySelector('.remove-slot').addEventListener('click', function(){
      row.remove();
    });

    idx++;
  }

  // repopulate dari oldEntries jika ada; else buat 2 default slot
  if (Array.isArray(oldEntries) && oldEntries.length > 0) {
    oldEntries.forEach(e => addSlot(e));
  } else {
    addSlot({periode:1, jenis:'pelajaran'});
    addSlot({periode:2, jenis:'pelajaran'});
  }

  document.getElementById('add-slot').addEventListener('click', function(){
    addSlot();
    // scroll ke slot terbaru
    const last = container.lastElementChild;
    if (last) last.scrollIntoView({behavior:'smooth', block:'center'});
  });
});
</script>
@endsection
