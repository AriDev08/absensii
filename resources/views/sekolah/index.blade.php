{{-- resources/views/sekolah/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Data Sekolah/Lokasi')
@section('subtitle', 'Kelola titik geofence dan info WiFi')

@section('content')
<div class="max-w-6xl mx-auto">

  <style>
    .card-bg.force-theme,
    .card-bg.force-theme .force-bg,
    .card-bg.force-theme table thead,
    .card-bg.force-theme table tbody {
      background-color: #ffffff !important;
      color: #111827 !important;
    }
    .card-bg.force-theme .force-border { border-color: #e5e7eb !important; }
    .card-bg.force-theme table tbody td { color: #374151 !important; }

    .dark .card-bg.force-theme,
    .dark .card-bg.force-theme .force-bg,
    .dark .card-bg.force-theme table thead {
      background-color: #374151 !important;
      color: #e5e7eb !important;
    }
    .dark .card-bg.force-theme table tbody { background-color: #1f2937 !important; }
    .dark .card-bg.force-theme .force-border { border-color: #4b5563 !important; }
    .dark .card-bg.force-theme table tbody td { color: #e5e7eb !important; }
  </style>

  <div class="card-bg force-theme p-6 rounded-lg shadow-sm bg-white dark:bg-gray-700">

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-4">
      <div>
        <h2 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Data Sekolah / Lokasi</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400">Total: <span class="font-medium">{{ $sekolahs->total() ?? 0 }}</span></p>
      </div>

      <div class="flex items-center gap-3">
        <form action="{{ route('sekolah.index') }}" method="GET" class="flex items-center gap-2">
          <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama lokasi / sekolah / SSID"
                 class="rounded p-2 shadow-sm border force-border force-bg" />

          <button type="submit" class="px-3 py-2 border rounded text-sm force-border force-bg">Cari</button>
          <a href="{{ route('sekolah.index') }}" class="px-3 py-2 border rounded text-sm force-border force-bg">Reset</a>
        </form>

        @php
          $createUrl = Route::has('sekolah.create') ? route('sekolah.create') : url('sekolah/create');
        @endphp
        <a href="{{ $createUrl }}" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded shadow text-sm">Tambah Sekolah</a>
      </div>
    </div>

    <div>
      <form id="bulk-form" method="POST" action="">
        @csrf
        <div class="rounded-lg overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600">
            <thead class="force-bg force-border">
              <tr>
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">#</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Nama Lokasi</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Nama Sekolah</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Alamat</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">SSID</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Password</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Radius (m)</th>
                <th class="px-4 py-3 text-center text-sm font-medium text-gray-600 dark:text-gray-300">Aksi</th>
              </tr>
            </thead>

            <tbody class="force-bg divide-y divide-gray-100 dark:bg-gray-800 dark:divide-gray-600">
              @forelse($sekolahs as $i => $item)
                <tr>
                  <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $sekolahs->firstItem() + $i }}</td>
                  <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $item->name }}</td>
                  <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $item->school_name ?? '-' }}</td>
                  <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $item->address ?? '-' }}</td>
                  <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $item->wifi_ssid ?? '-' }}</td>
                  <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200 font-mono">
                    @if($item->wifi_password) •••••••• @else - @endif
                  </td>
                  <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $item->radius }}</td>
                  <td class="px-4 py-3 text-center text-sm text-gray-700 dark:text-gray-200">
                    <div class="inline-flex items-center gap-2">
                      @if(Route::has('sekolah.edit'))
                        <a href="{{ route('sekolah.edit', $item->id) }}" class="px-2 py-1 border rounded text-sm text-gray-700 dark:text-gray-200 dark:border-gray-600">Edit</a>
                      @endif

                      <button type="button"
                              data-delete-url="{{ route('sekolah.destroy', $item->id) }}"
                              class="px-2 py-1 border rounded text-sm text-red-600 dark:text-red-400 btn-delete">
                        Hapus
                      </button>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="8" class="px-4 py-6 text-center text-sm text-gray-500 dark:text-gray-400">Belum ada data lokasi.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <div class="mt-4 flex items-center justify-between">
          <div class="text-sm text-gray-500 dark:text-gray-400">
            Menampilkan {{ $sekolahs->firstItem() ?? 0 }} - {{ $sekolahs->lastItem() ?? 0 }} dari {{ $sekolahs->total() ?? 0 }} lokasi
          </div>
          <div>
            {{ $sekolahs->appends(request()->query())->links() }}
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
  const csrfToken = '{{ csrf_token() }}';

  function flashError(msg){ try{ Swal.fire({ icon:'error', title:'Gagal', text: msg }); }catch(e){ alert(msg); } }
  function flashSuccess(msg){ try{ Swal.fire({ icon:'success', title:'Berhasil', text: msg, timer:1600, showConfirmButton:false }); }catch(e){ console.log(msg); } }

  document.querySelectorAll('.btn-delete').forEach(btn => {
    btn.addEventListener('click', function(){
      const deleteUrl = this.dataset.deleteUrl;
      Swal.fire({
        title: 'Yakin menghapus lokasi?',
        text: 'Data lokasi akan dihapus permanen.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, hapus',
        cancelButtonText: 'Batal'
      }).then(result => {
        if (!result.isConfirmed) return;
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = deleteUrl;
        form.style.display = 'none';
        form.innerHTML = `<input type="hidden" name="_token" value="${csrfToken}"><input type="hidden" name="_method" value="DELETE">`;
        document.body.appendChild(form);
        form.submit();
      });
    });
  });
});
</script>
@endpush

@endsection
