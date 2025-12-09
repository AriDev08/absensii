@extends('layouts.app')

@section('title','Rekap Absensi')
@section('subtitle','Lihat dan filter rekap absensi')

@section('content')
<div class="max-w-6xl mx-auto">

  <style>
    /* FORCE STYLE: pastikan light = putih, dark = gray-700 */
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
    .card-bg.force-theme table tbody td {
      color: #374151 !important; /* gray-700 */
    }
    .dark .card-bg.force-theme,
    .dark .card-bg.force-theme .force-bg,
    .dark .card-bg.force-theme table thead {
      background-color: #374151 !important; /* gray-700 */
      color: #e5e7eb !important;
    }
    .dark .card-bg.force-theme table tbody {
      background-color: #1f2937 !important; /* gray-800 */
    }
    .dark .card-bg.force-theme .force-border {
      border-color: #4b5563 !important;
    }
    .dark .card-bg.force-theme table tbody td {
      color: #e5e7eb !important;
    }

    /* sedikit styling untuk tombol kecil */
    .small-btn { padding: .35rem .6rem; font-size:.875rem; border-radius:.375rem; }
  </style>

  <div class="card-bg force-theme p-6 rounded-lg shadow-sm bg-white dark:bg-gray-700">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h2 class="text-xl font-semibold text-gray-900 dark:text-gray-200">Rekap Absensi</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400">Total record: <span class="font-medium">{{ $data->total() ?? 0 }}</span></p>
      </div>

      <div class="flex items-center gap-3">
        <a href="{{ route('absensi.rekap') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded shadow text-sm">Refresh</a>
      </div>
    </div>

    {{-- Filter area --}}
    <div class="rounded-lg overflow-x-auto mb-4">
      <form id="filterForm" class="flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-sm text-gray-600 dark:text-gray-300">Kelas</label>
            <select name="kelas_id" id="kelas_id" class="border p-2 rounded">
                <option value="">-- Semua Kelas --</option>
                @foreach($kelasList as $k)
                    <option value="{{ $k->id }}" {{ ($filters['kelas_id'] ?? '') == $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm text-gray-600 dark:text-gray-300">Dari</label>
            <input type="date" name="tanggal_from" id="tanggal_from" value="{{ $filters['from'] ?? '' }}" class="border p-2 rounded" />
        </div>
        <div>
            <label class="block text-sm text-gray-600 dark:text-gray-300">Sampai</label>
            <input type="date" name="tanggal_to" id="tanggal_to" value="{{ $filters['to'] ?? '' }}" class="border p-2 rounded" />
        </div>

        <div>
            <label class="block text-sm text-gray-600 dark:text-gray-300">Status</label>
            <select id="status" name="status[]" multiple class="border p-2 h-24 rounded">
                @php $all = ['hadir','telat','izin','sakit','alpha','pulang']; @endphp
                @foreach($all as $s)
                    <option value="{{ $s }}" {{ in_array($s, $filters['statuses'] ?? []) ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-col gap-2">
            <button type="button" id="btnFilter" class="bg-blue-600 text-white small-btn">Filter</button>
            <button type="button" id="btnExport" class="bg-green-600 text-white small-btn">Export CSV</button>
        </div>

        <div class="flex flex-col gap-2">
            <button type="button" id="btnAll" class="border small-btn">Tampilkan Semua</button>
            <button type="button" id="btnToday" class="border small-btn">Hari Ini</button>
        </div>
      </form>
    </div>

    {{-- summary --}}
    <div id="summary" class="mb-4">
        <strong>Ringkasan:</strong>
        @if($counts && $counts->count())
            @foreach($counts as $k => $v)
                <span class="inline-block px-2 py-1 bg-gray-100 rounded mr-2">{{ $k }}: {{ $v }}</span>
            @endforeach
        @else
            <span class="inline-block px-2 py-1 bg-gray-100 rounded mr-2">Belum ada data</span>
        @endif
    </div>

    {{-- tabel --}}
    <div class="rounded-lg overflow-x-auto">
      <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600">
        <thead class="force-bg force-border">
          <tr>
            <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">#</th>
            <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Tanggal</th>
            <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Jam</th>
            <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Nama</th>
            <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">NIS</th>
            <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Kelas</th>
            <th class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Status</th>
          </tr>
        </thead>
        <tbody id="resultsBody" class="force-bg divide-y divide-gray-100 dark:bg-gray-800 dark:divide-gray-600">
          {{-- initial server-rendered rows --}}
          @forelse($data as $i => $row)
            <tr>
              <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $data->firstItem() + $i }}</td>
              <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $row->tanggal }}</td>
              <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $row->jam }}</td>
              <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $row->siswa->nama ?? '-' }}</td>
              <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $row->siswa->nis ?? '-' }}</td>
              <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $row->siswa->kelas->nama_kelas ?? '-' }}</td>
              <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $row->status }}</td>
            </tr>
          @empty
            <tr><td colspan="7" class="px-4 py-6 text-center text-sm text-gray-500 dark:text-gray-400">Belum ada data.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="mt-4 flex items-center justify-between">
      <div class="text-sm text-gray-500 dark:text-gray-400">
        Menampilkan {{ $data->firstItem() ?? 0 }} - {{ $data->lastItem() ?? 0 }} dari {{ $data->total() ?? 0 }}
      </div>
      <div>
        {{ $data->links() }}
      </div>
    </div>
  </div>
</div>

<script>
function renderRowsFromJson(rows) {
    // rows = array of absensi objects (from AJAX)
    const body = document.getElementById('resultsBody');
    body.innerHTML = '';
    if (!rows || rows.length === 0) {
        body.innerHTML = '<tr><td colspan="7" class="px-4 py-6 text-center text-sm text-gray-500 dark:text-gray-400">Belum ada data.</td></tr>';
        return;
    }

    rows.forEach((item, idx) => {
        const siswa = item.siswa || {};
        const kelas = (siswa.kelas) ? siswa.kelas : {};
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">${idx+1}</td>
            <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">${item.tanggal ?? ''}</td>
            <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">${item.jam ?? ''}</td>
            <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">${siswa.nama ?? ''}</td>
            <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">${siswa.nis ?? ''}</td>
            <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">${kelas.nama_kelas ?? ''}</td>
            <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">${item.status ?? ''}</td>
        `;
        body.appendChild(tr);
    });
}

function updateSummary(counts) {
    const summary = document.getElementById('summary');
    let html = '<strong>Ringkasan:</strong> ';
    if (!counts || Object.keys(counts).length === 0) {
        html += '<span class="inline-block px-2 py-1 bg-gray-100 rounded mr-2">Belum ada data</span>';
    } else {
        for (let k in counts) {
            html += `<span class="inline-block px-2 py-1 bg-gray-100 rounded mr-2">${k}: ${counts[k]}</span>`;
        }
    }
    summary.innerHTML = html;
}

function doFilterAndRender(paramsObj = null) {
    const form = document.getElementById('filterForm');
    const formData = new FormData(form);

    if (paramsObj) {
        Object.keys(paramsObj).forEach(k => formData.set(k, paramsObj[k]));
    }

    const params = new URLSearchParams();
    for (const pair of formData.entries()) {
        params.append(pair[0], pair[1]);
    }

    fetch("{{ route('absensi.rekap') }}?"+params.toString(), {
        headers: { 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(res => {
        if (!res.ok) { alert('Gagal ambil data'); return; }
        renderRowsFromJson(res.data || []);
        updateSummary(res.meta && res.meta.counts ? res.meta.counts : {});
    })
    .catch(err => { console.error(err); alert('Error'); });
}

document.getElementById('btnFilter').addEventListener('click', () => doFilterAndRender());

document.getElementById('btnAll').addEventListener('click', function(){
    document.getElementById('kelas_id').value = '';
    document.getElementById('tanggal_from').value = '';
    document.getElementById('tanggal_to').value = '';
    const statusSel = document.getElementById('status');
    for (let i=0;i<statusSel.options.length;i++) statusSel.options[i].selected = false;
    doFilterAndRender();
});

document.getElementById('btnToday').addEventListener('click', function(){
    const today = new Date().toISOString().slice(0,10);
    document.getElementById('tanggal_from').value = today;
    document.getElementById('tanggal_to').value = today;
    doFilterAndRender();
});

document.getElementById('btnExport').addEventListener('click', function(){
    const form = document.getElementById('filterForm');
    const params = new URLSearchParams(new FormData(form));
    window.location = "{{ route('absensi.rekap') }}?export=excel&" + params.toString();
});
</script>
@endsection
