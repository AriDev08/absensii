{{-- resources/views/violations/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Data Pelanggaran')
@section('subtitle', 'Kelola catatan pelanggaran siswa — lihat, tambah, hapus')

@section('content')
<div class="max-w-6xl mx-auto">
  <style>
    .card-bg.force-theme, .card-bg.force-theme .force-bg, .card-bg.force-theme table thead, .card-bg.force-theme table tbody {
      background-color: #ffffff !important; color: #111827 !important;
    }
    .card-bg.force-theme .force-border { border-color: #e5e7eb !important; }
    .card-bg.force-theme table tbody td { color: #374151 !important; }
    .dark .card-bg.force-theme, .dark .card-bg.force-theme .force-bg, .dark .card-bg.force-theme table thead {
      background-color: #374151 !important; color: #e5e7eb !important;
    }
    .dark .card-bg.force-theme table tbody { background-color: #1f2937 !important; }
    .dark .card-bg.force-theme .force-border { border-color: #4b5563 !important; }
    .notes-cell { max-width: 340px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  </style>

  <div class="card-bg force-theme p-6 rounded-lg shadow-sm bg-white dark:bg-gray-700">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-4">
      <div>
        <h2 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Data Pelanggaran</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400">Total: <span class="font-medium">{{ $violations->total() ?? 0 }}</span></p>
      </div>

      <div class="flex items-center gap-3">
        <form action="{{ route('violations.index') }}" method="GET" class="flex items-center gap-2">
          <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama/nis/catatan" class="rounded p-2 shadow-sm border force-border force-bg" />

          <select name="kelas_id" class="rounded p-2 border force-border force-bg">
            <option value="">Semua Kelas</option>
            @isset($kelas)
              @foreach($kelas as $k)
                <option value="{{ $k->id }}" {{ request('kelas_id') == $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
              @endforeach
            @endisset
          </select>

          <button type="submit" class="px-3 py-2 border rounded text-sm force-border force-bg">Filter</button>
          <a href="{{ route('violations.index') }}" class="px-3 py-2 border rounded text-sm force-border force-bg">Reset</a>
        </form>

        <a href="{{ route('violations.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded shadow text-sm">Tambah Pelanggaran</a>
        <a href="{{ route('rules.index') }}" class="px-3 py-2 border rounded text-sm force-border force-bg">Atur Peraturan</a>
      </div>
    </div>

    <div>
      <div class="rounded-lg overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600">
          <thead class="force-bg force-border">
            <tr>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">#</th>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Siswa</th>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Pelanggaran</th>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Points</th>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Catatan</th>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Kejadian</th>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Pelapor</th>
              <th class="px-4 py-3 text-center text-sm font-medium text-gray-600 dark:text-gray-300">Aksi</th>
            </tr>
          </thead>

          <tbody class="force-bg divide-y divide-gray-100 dark:bg-gray-800 dark:divide-gray-600">
            @forelse($violations as $i => $v)
              <tr>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $violations->firstItem() + $i }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">
                  <a href="{{ route('siswa.show', $v->siswa->id) }}" class="link">
                    <div class="font-medium">{{ $v->siswa->nama }}</div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $v->siswa->nis }} — {{ $v->siswa->kelas?->nama_kelas }}</div>
                  </a>
                </td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $v->rule->name ?? '-' }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $v->points }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200 notes-cell" title="{{ $v->notes ?? '-' }}">{{ $v->notes ?? '-' }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $v->occurred_at?->format('Y-m-d H:i') ?? $v->created_at->format('Y-m-d H:i') }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $v->reported_name ?? ($v->reported_by ? 'User '.$v->reported_by : '-') }}</td>
                <td class="px-4 py-3 text-center text-sm text-gray-700 dark:text-gray-200">
                  <div class="inline-flex items-center gap-2">
                    <a href="{{ route('violations.show', $v->id) }}" class="px-2 py-1 border rounded text-sm">Lihat</a>

                    <form action="{{ route('violations.destroy', $v->id) }}" method="POST" onsubmit="return confirm('Hapus pelanggaran ini?')">
                      @csrf @method('DELETE')
                      <button class="px-2 py-1 border rounded text-sm text-red-600" type="submit">Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="8" class="px-4 py-6 text-center text-sm text-gray-500 dark:text-gray-400">Belum ada pelanggaran.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="mt-4 flex items-center justify-between">
        <div class="text-sm text-gray-500 dark:text-gray-400">
          Menampilkan {{ $violations->firstItem() ?? 0 }} - {{ $violations->lastItem() ?? 0 }} dari {{ $violations->total() ?? 0 }} pelanggaran
        </div>
        <div>
          {{ $violations->appends(request()->query())->links() }}
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
