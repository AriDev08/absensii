{{-- resources/views/kelas/index.blade.php --}}
@extends('layouts.app')

@section('title','Daftar Kelas')
@section('subtitle','Kelola data kelas — tambah, edit, atau hapus')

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

    .dark .card-bg.force-theme table tbody td {
      color: #e5e7eb !important;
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

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-4">
      <div>
        <h2 class="text-xl font-semibold text-gray-900 dark:text-gray-500">Daftar Kelas</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400">Total: <span class="font-medium">{{ $kelas->total() ?? 0 }}</span></p>
      </div>

      <div class="flex items-center gap-3">
        <form action="{{ route('kelas.index') }}" method="GET" class="flex items-center gap-2">
          <input
            type="text"
            name="q"
            value="{{ request('q') }}"
            placeholder="Cari nama / angkatan / singkatan"
            class="rounded p-2 shadow-sm border force-border force-bg"
          />
          <button type="submit" class="px-3 py-2 border rounded text-sm force-border force-bg">Cari</button>
          <a href="{{ route('kelas.index') }}" class="px-3 py-2 border rounded text-sm force-border force-bg">Reset</a>
        </form>

        <a href="{{ route('kelas.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded shadow text-sm">
          Tambah Kelas
        </a>
      </div>
    </div>

    <div class="rounded-lg overflow-x-auto">
      <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600">
        <thead class="force-bg force-border">
          <tr>
            <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-600">#</th>
            <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-600">Nama Kelas</th>
            <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-600">Angkatan</th>
            <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-600">Singkatan</th>
            <th class="px-4 py-3 text-center text-sm font-medium text-gray-600 dark:text-gray-600">Aksi</th>
          </tr>
        </thead>
        <tbody class="force-bg divide-y divide-gray-100 dark:bg-gray-800 dark:divide-gray-600">
          @forelse($kelas as $i => $k)
            <tr>
              <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $kelas->firstItem() + $i }}</td>
              <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $k->nama_kelas }}</td>
              <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $k->angkatan ?? '-' }}</td>
              <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $k->singkatan ?? '-' }}</td>
              <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200 text-center">
                <div class="inline-flex items-center gap-2">
                  <a href="{{ route('kelas.edit', $k->id) }}" class="px-2 py-1 border rounded text-sm text-gray-700 dark:text-gray-200 dark:border-gray-600">Edit</a>
                  <a href="{{ route('kelas.show', $k->id) }}" class="px-2 py-1 border rounded text-sm text-gray-700 dark:text-gray-200 dark:border-gray-600">Lihat</a>

                  <form action="{{ route('kelas.destroy', $k->id) }}" method="POST" class="inline-block delete-form">
                    @csrf
                    @method('DELETE')
                    <button type="button" class="px-2 py-1 border rounded text-sm text-red-600 dark:text-red-400 btn-delete">Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="px-4 py-6 text-center text-sm text-gray-500 dark:text-gray-400">Belum ada data kelas.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="mt-4 flex items-center justify-between">
      <div class="text-sm text-gray-500 dark:text-gray-400">
        Menampilkan {{ $kelas->firstItem() ?? 0 }} - {{ $kelas->lastItem() ?? 0 }} dari {{ $kelas->total() ?? 0 }}
      </div>
      <div>
        {{ $kelas->appends(request()->query())->links() }}
      </div>
    </div>
  </div> {{-- end card-bg --}}
</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    // jika pernah force light sebelumnya, hapus nilai theme di localStorage agar toggle normal
    try { if (localStorage.getItem('theme') === 'light') localStorage.removeItem('theme'); } catch(e){}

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
