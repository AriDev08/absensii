{{-- resources/views/jadwal/index.blade.php --}}
@extends('layouts.app')

@section('title','Daftar Jadwal')
@section('subtitle','Kelola jadwal — tambah, edit, lihat, atau hapus')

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
        <h2 class="text-xl font-semibold text-gray-900 dark:text-gray-200">Daftar Jadwal</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400">Total: <span class="font-medium">{{ $jadwals->total() ?? ($jadwals->count() ?? 0) }}</span></p>
      </div>

      <div class="flex items-center gap-3">
        {{-- filter kelas --}}
        <form action="{{ route('jadwal.index') }}" method="GET" class="flex items-center gap-2">
          <select name="kelas" class="rounded p-2 shadow-sm border force-border force-bg text-sm">
            <option value="">-- Semua Kelas --</option>
            @foreach($kelasOptions as $k)
              <option value="{{ $k->id }}" {{ (string)request('kelas') === (string)$k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
            @endforeach
          </select>
          <button type="submit" class="px-3 py-2 border rounded text-sm force-border force-bg">Filter</button>
          <a href="{{ route('jadwal.index') }}" class="px-3 py-2 border rounded text-sm force-border force-bg">Reset</a>
        </form>

        {{-- tombol tambah langsung ke halaman create --}}
        <a href="{{ route('jadwal.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded shadow text-sm">
          Tambah Jadwal
        </a>
      </div>
    </div>

    <div class="rounded-lg overflow-x-auto">
      @if($jadwals->isEmpty())
        <div class="p-6">
          <p class="text-sm text-gray-500 dark:text-gray-400">Tidak ada jadwal.</p>
          <div class="mt-3">
            {{-- langsung menuju halaman create --}}
            <a href="{{ route('jadwal.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded shadow text-sm">
              Buat Jadwal Baru
            </a>
          </div>
        </div>
      @else
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600">
          <thead class="force-bg force-border">
            <tr>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-400">Kelas</th>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-400">Hari</th>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-400">Periode</th>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-400">Jenis</th>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-400">Jam</th>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-400">Mata Pelajaran</th>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-400">Guru</th>
              <th class="px-4 py-3 text-center text-sm font-medium text-gray-600 dark:text-gray-400">Aksi</th>
            </tr>
          </thead>
          <tbody class="force-bg divide-y divide-gray-100 dark:bg-gray-800 dark:divide-gray-600">
            @foreach($jadwals as $i => $jadwal)
              <tr>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $jadwal->kelas->nama_kelas ?? '-' }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $jadwal->hari ?? '-' }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $jadwal->periode ?? '-' }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ ucfirst($jadwal->jenis) }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">
                  {{ $jadwal->jam_mulai ? substr($jadwal->jam_mulai,0,5) : '-' }} - {{ $jadwal->jam_selesai ? substr($jadwal->jam_selesai,0,5) : '-' }}
                </td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $jadwal->mata_pelajaran ?? '-' }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $jadwal->guru->name ?? '-' }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200 text-center">
                  <div class="inline-flex items-center gap-2">
                    <a href="{{ route('jadwal.show', $jadwal->id) }}" class="px-2 py-1 border rounded text-sm text-gray-700 dark:text-gray-200 dark:border-gray-600">Lihat</a>
                    <a href="{{ route('jadwal.edit', $jadwal->id) }}" class="px-2 py-1 border rounded text-sm text-gray-700 dark:text-gray-200 dark:border-gray-600">Edit</a>

                    <form action="{{ route('jadwal.destroy', $jadwal->id) }}" method="POST" class="inline-block delete-form">
                      @csrf
                      @method('DELETE')
                      <button type="button" class="px-2 py-1 border rounded text-sm text-red-600 dark:text-red-400 btn-delete">Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      @endif
    </div>

    <div class="mt-4 flex items-center justify-between">
      <div class="text-sm text-gray-500 dark:text-gray-400">
        Menampilkan {{ $jadwals->firstItem() ?? 0 }} - {{ $jadwals->lastItem() ?? 0 }} dari {{ $jadwals->total() ?? ($jadwals->count() ?? 0) }}
      </div>
      <div>
        {{ $jadwals->appends(request()->query())->links() }}
      </div>
    </div>
  </div> {{-- end card-bg --}}
</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    // jika pernah force light sebelumnya, hapus nilai theme di localStorage agar toggle normal
    try { if (localStorage.getItem('theme') === 'light') localStorage.removeItem('theme'); } catch(e){}

    // konfirmasi hapus menggunakan SweetAlert
    document.querySelectorAll('.btn-delete').forEach(btn => {
      btn.addEventListener('click', function(){
        const form = this.closest('form');
        Swal.fire({
          title: 'Yakin menghapus?',
          text: 'Data jadwal akan dihapus secara permanen.',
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
