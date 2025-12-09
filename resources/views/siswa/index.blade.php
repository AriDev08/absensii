{{-- resources/views/siswa/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Daftar Siswa')
@section('subtitle', 'Kelola data siswa — cari, edit, atau hapus')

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

    /* pastikan di dark mode teks tbody tetap terang */
    .dark .card-bg.force-theme table tbody td {
      color: #e5e7eb !important;
    }
  </style>

  {{-- Card wrapper: pakai class force-theme supaya style di atas bekerja --}}
  <div class="card-bg force-theme p-6 rounded-lg shadow-sm bg-white dark:bg-gray-700">

    @if(session('success'))
      <script>
        document.addEventListener('DOMContentLoaded', () => {
          Swal.fire({ icon: 'success', title: 'Berhasil!', text: '{{ session("success") }}', timer: 2200, showConfirmButton: false });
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
        <h2 class="text-xl font-semibold text-gray-900 dark:text-gray-500">Daftar Siswa</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400">Total: <span class="font-medium">{{ $siswa->total() ?? 0 }}</span></p>
      </div>

      <div class="flex items-center gap-3">
        <form action="{{ route('siswa.index') }}" method="GET" class="flex items-center gap-2">
          <!-- search input: berikan kelas force-bg & force-border supaya dipaksakan warna -->
          <input
            type="text"
            name="q"
            value="{{ request('q') }}"
            placeholder="Cari NIS / Nama / Kelas"
            class="rounded p-2 shadow-sm border force-border force-bg"
          />

          <!-- search button + reset -->
          <button type="submit" class="px-3 py-2 border rounded text-sm force-border force-bg">
            Cari
          </button>

          <a href="{{ route('siswa.index') }}" class="px-3 py-2 border rounded text-sm force-border force-bg">
            Reset
          </a>
        </form>

        <a href="{{ route('siswa.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded shadow text-sm">
          Tambah Siswa
        </a>

        @if(Route::has('siswa.export'))
          <a href="{{ route('siswa.export', request()->only('q')) }}" class="px-3 py-2 border rounded text-sm force-border force-bg">
            Export CSV
          </a>
        @endif
      </div>
    </div>

    {{-- Bulk actions form --}}
    <form id="bulk-action-form" method="POST" action="">
      @csrf
      <div class="mb-3 flex items-center gap-3">
        <!-- Select all button: beri kelas force-bg supaya putih di light, abu di dark -->
        <button type="button" id="btn-select-all" class="px-3 py-2 border rounded text-sm force-border force-bg">
          Select All
        </button>

        <button type="button" id="btn-naik-terpilih" class="inline-flex items-center gap-2 px-3 py-2 bg-amber-600 text-white rounded shadow text-sm">
          Naik Kelas Terpilih
        </button>

        <button type="button" id="btn-delete-terpilih" class="inline-flex items-center gap-2 px-3 py-2 bg-red-600 text-white rounded shadow text-sm">
          Hapus Terpilih
        </button>

        <span class="text-sm text-gray-500 dark:text-gray-400 ml-4">Pilih siswa lalu klik aksi.</span>
      </div>

      <!-- table wrapper: thead & tbody diberi style via CSS di atas -->
      <div class="rounded-lg overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600">
          <thead class="force-bg force-border">
            <tr>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-600">
                <input id="checkbox-all" type="checkbox" class="h-4 w-4 accent-indigo-600 dark:accent-gray-300">
              </th>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-600">#</th>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-600">NIS</th>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-600">Absen</th>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-600">Nama</th>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-600">Kelas</th>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-600">Jurusan</th>
              <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-600">No Kartu</th>
              <th class="px-4 py-3 text-center text-sm font-medium text-gray-600 dark:text-gray-600">Aksi</th>
            </tr>
          </thead>

          <tbody class="force-bg divide-y divide-gray-100 dark:bg-gray-800 dark:divide-gray-600">
            @forelse($siswa as $i => $item)
              <tr>
                <td class="px-4 py-3">
                  <input type="checkbox" name="selected[]" value="{{ $item->id }}" class="row-checkbox h-4 w-4 accent-indigo-600 dark:accent-gray-300">
                </td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $siswa->firstItem() + $i }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $item->nis }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $item->absen }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $item->nama }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">
                  {{ optional($item->kelas)->nama_kelas ?? '-' }}
                  @if(optional($item->kelas)->singkatan) — {{ optional($item->kelas)->singkatan }} @endif
                  @if(optional($item->kelas)->angkatan) ({{ optional($item->kelas)->angkatan }}) @endif
                </td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ optional($item->jurusan)->nama_jurusan ?? '-' }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200 font-mono">{{ $item->nokartu ?? '-' }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200 text-center">
                  <div class="inline-flex items-center gap-2">
                    <a href="{{ route('siswa.edit', $item->id) }}" class="px-2 py-1 border rounded text-sm text-gray-700 dark:text-gray-200 dark:border-gray-600">Edit</a>
                    <a href="{{ route('siswa.show', $item->id) }}" class="px-2 py-1 border rounded text-sm text-gray-700 dark:text-gray-200 dark:border-gray-600">Lihat</a>

                    <button
                      type="button"
                      class="px-2 py-1 border rounded text-sm text-red-600 dark:text-red-400 btn-delete"
                      data-delete-url="{{ route('siswa.destroy', $item->id) }}"
                    >Hapus</button>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="9" class="px-4 py-6 text-center text-sm text-gray-500 dark:text-gray-400">Belum ada data siswa.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="mt-4 flex items-center justify-between">
        <div class="text-sm text-gray-500 dark:text-gray-400">
          Menampilkan {{ $siswa->firstItem() ?? 0 }} - {{ $siswa->lastItem() ?? 0 }} dari {{ $siswa->total() ?? 0 }} siswa
        </div>
        <div>
          {{ $siswa->appends(request()->query())->links() }}
        </div>
      </div>
    </form>
  </div> {{-- end card-bg --}}
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const csrfToken = '{{ csrf_token() }}';

  // debug: jika pernah force light sebelumnya, hapus nilai theme di localStorage agar toggle normal
  try { if (localStorage.getItem('theme') === 'light') localStorage.removeItem('theme'); } catch(e){}

  function getSelectedIds() {
    return Array.from(document.querySelectorAll('.row-checkbox:checked')).map(cb => cb.value);
  }

  async function postJson(url, payload) {
    const res = await fetch(url, {
      method: 'POST',
      mode: 'same-origin',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify(payload)
    });
    return res;
  }

  function flashError(msg) { try { Swal.fire({ icon:'error', title:'Gagal', text: msg }); } catch(e){ alert(msg); } }
  function flashSuccess(msg) { try { Swal.fire({ icon:'success', title:'Berhasil', text: msg, timer: 1800, showConfirmButton:false }); } catch(e){ console.log(msg); } }

  const checkboxAll = document.getElementById('checkbox-all');
  checkboxAll?.addEventListener('change', function(){ document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = this.checked); });

  const btnSelectAll = document.getElementById('btn-select-all');
  btnSelectAll?.addEventListener('click', () => {
    const rows = Array.from(document.querySelectorAll('.row-checkbox'));
    const anyUnchecked = rows.some(cb => !cb.checked);
    rows.forEach(cb => cb.checked = anyUnchecked);
    if (checkboxAll) checkboxAll.checked = anyUnchecked;
  });

  document.querySelectorAll('.btn-delete').forEach(btn => {
    btn.addEventListener('click', function(){
      const deleteUrl = this.dataset.deleteUrl;
      Swal.fire({
        title: 'Yakin menghapus?',
        text: 'Data siswa akan dihapus secara permanen.',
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
        const tokenInput = document.createElement('input');
        tokenInput.type = 'hidden'; tokenInput.name = '_token'; tokenInput.value = csrfToken;
        form.appendChild(tokenInput);
        const methodInput = document.createElement('input');
        methodInput.type = 'hidden'; methodInput.name = '_method'; methodInput.value = 'DELETE';
        form.appendChild(methodInput);
        document.body.appendChild(form);
        form.submit();
        setTimeout(()=>{ if (form.parentNode) form.parentNode.removeChild(form); }, 2000);
      });
    });
  });

  const btnNaik = document.getElementById('btn-naik-terpilih');
  btnNaik?.addEventListener('click', async () => {
    const ids = getSelectedIds();
    if (ids.length === 0) { Swal.fire({ icon: 'warning', title: 'Tidak ada siswa terpilih', text: 'Pilih minimal satu siswa.' }); return; }
    const confirmed = await Swal.fire({
      title: 'Konfirmasi Naik Kelas',
      html: `<p>Promosikan ${ids.length} siswa.<br>Aturan: <strong>X → XI, XI → XII, XII → dihapus (lulus)</strong>.</p>`,
      icon: 'warning', showCancelButton: true, confirmButtonText: 'Ya, promosikan', cancelButtonText: 'Batal'
    });
    if (!confirmed.isConfirmed) return;
    try {
      const url = "{{ route('siswa.bulk.promote') }}";
      const res = await postJson(url, { selected: ids });
      if (res.ok) { flashSuccess('Siswa berhasil dipromosikan — memuat ulang...'); setTimeout(()=> location.reload(), 800); }
      else { const text = await res.text(); console.error('bulk promote error:', res.status, text); flashError('Terjadi kesalahan saat promosi. Cek console.'); }
    } catch (err) { console.error('fetch error', err); flashError('Gagal menghubungi server. Cek koneksi atau console.'); }
  });

  const btnDelete = document.getElementById('btn-delete-terpilih');
  btnDelete?.addEventListener('click', async () => {
    const ids = getSelectedIds();
    if (ids.length === 0) { Swal.fire({ icon: 'warning', title: 'Tidak ada siswa terpilih', text: 'Pilih minimal satu siswa.' }); return; }
    const confirmed = await Swal.fire({ title: 'Konfirmasi Hapus', text: `Hapus permanen ${ids.length} siswa terpilih?`, icon: 'warning', showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal' });
    if (!confirmed.isConfirmed) return;
    try {
      const url = "{{ route('siswa.bulk.delete') }}";
      const res = await postJson(url, { selected: ids });
      if (res.ok) { flashSuccess('Siswa terpilih telah dihapus — memuat ulang...'); setTimeout(()=> location.reload(), 700); }
      else { const text = await res.text(); console.error('bulk delete error:', res.status, text); flashError('Terjadi kesalahan saat menghapus. Cek console.'); }
    } catch (err) { console.error('fetch error', err); flashError('Gagal menghubungi server. Cek koneksi atau console.'); }
  });

});
</script>

@endsection
