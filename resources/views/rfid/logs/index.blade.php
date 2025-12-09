{{-- resources/views/rfid/logs/index.blade.php --}}
@extends('layouts.app')

@section('title','Log RFID')

@section('content')
<div class="max-w-6xl mx-auto">

  {{-- FORCE STYLE: pastikan light = putih, dark = gray-700
       - Pakai !important supaya tidak tertimpa theme global sementara.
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

    /* buat isi tbody td lebih gelap di light mode (override text-gray-200 yang terlalu terang) */
    .card-bg.force-theme table tbody td {
      color: #374151 !important; /* gray-700 */
    }

    /* dark mode */
    .dark .card-bg.force-theme,
    .dark .card-bg.force-theme .force-bg,
    .dark .card-bg.force-theme table thead {
      background-color: #374151 !important; /* gray-700 */
      color: #e5e7eb !important;
    }
    .dark .card-bg.force-theme table tbody {
      background-color: #1f2937 !important; /* gray-800 for rows area */
    }
    .dark .card-bg.force-theme .force-border {
      border-color: #4b5563 !important;
    }

    /* pastikan di dark mode teks tbody tetap terang */
    .dark .card-bg.force-theme table tbody td {
      color: #e5e7eb !important;
    }
  </style>

  <div class="card-bg force-theme p-6 rounded-lg shadow-sm bg-white dark:bg-gray-700">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-xl font-semibold text-gray-900 dark:text-gray-500">Log RFID</h2>
      <div>
        <a href="{{ route('rfid.logs.export', request()->query()) }}" class="px-3 py-2 border rounded text-sm force-border force-bg">
          Export CSV
        </a>
      </div>
    </div>

    <form class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-4" method="get">
      <input
        type="text"
        name="nokartu"
        value="{{ request('nokartu') }}"
        placeholder="No kartu"
        class="p-2 border rounded force-border force-bg"
      >
      <input
        type="text"
        name="siswa"
        value="{{ request('siswa') }}"
        placeholder="Nama siswa"
        class="p-2 border rounded force-border force-bg"
      >
      <input
        type="date"
        name="from"
        value="{{ request('from') }}"
        class="p-2 border rounded force-border force-bg"
      >
      <input
        type="date"
        name="to"
        value="{{ request('to') }}"
        class="p-2 border rounded force-border force-bg"
      >

      <div class="md:col-span-4">
        <button type="submit" class="px-3 py-2 bg-indigo-600 text-white rounded text-sm">Filter</button>
        <a href="{{ route('rfid.logs.index') }}" class="ml-2 px-3 py-2 border rounded text-sm force-border force-bg">Reset</a>
      </div>
    </form>

    <div class="rounded-lg overflow-x-auto">
      <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600">
        <thead class="force-bg force-border">
          <tr class="text-left">
            <th class="p-2 text-sm font-medium text-gray-600 dark:text-gray-600">#</th>
            <th class="p-2 text-sm font-medium text-gray-600 dark:text-gray-600">No Kartu</th>
            <th class="p-2 text-sm font-medium text-gray-600 dark:text-gray-600">Siswa</th>
            <th class="p-2 text-sm font-medium text-gray-600 dark:text-gray-600">Source</th>
            <th class="p-2 text-sm font-medium text-gray-600 dark:text-gray-600">IP</th>
            <th class="p-2 text-sm font-medium text-gray-600 dark:text-gray-600">Waktu</th>
          </tr>
        </thead>

        <tbody class="force-bg divide-y divide-gray-100 dark:bg-gray-800 dark:divide-gray-600">
          @forelse($logs as $log)
            <tr>
              {{-- isi tabel sekarang lebih gelap di light mode via CSS override dan kelas berikut --}}
              <td class="p-2 text-sm text-gray-700 dark:text-gray-200">{{ $log->id }}</td>
              <td class="p-2 text-sm text-gray-700 dark:text-gray-200 font-mono">{{ $log->nokartu }}</td>
              <td class="p-2 text-sm text-gray-700 dark:text-gray-200">{{ optional($log->siswa)->nama ?? '-' }} ({{ $log->siswa_id ?? '-' }})</td>
              <td class="p-2 text-sm text-gray-700 dark:text-gray-200">{{ $log->source }}</td>
              <td class="p-2 text-sm text-gray-700 dark:text-gray-200">{{ $log->ip }}</td>
              <td class="p-2 text-sm text-gray-600 dark:text-gray-400">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="p-4 text-center text-sm text-gray-500 dark:text-gray-400">Tidak ada log.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="mt-4 p-4 flex items-center justify-between">
      <div class="text-sm text-gray-500 dark:text-gray-400">
        Menampilkan {{ $logs->firstItem() ?? 0 }} - {{ $logs->lastItem() ?? 0 }} dari {{ $logs->total() ?? 0 }}
      </div>
      <div>
        {{ $logs->appends(request()->query())->links() }}
      </div>
    </div>
  </div> {{-- end card-bg --}}
</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    // debug: jika pernah force light sebelumnya, hapus nilai theme di localStorage agar toggle normal
    try { if (localStorage.getItem('theme') === 'light') localStorage.removeItem('theme'); } catch(e){}
  });
</script>
@endsection
