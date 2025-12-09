@extends('layouts.app')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-gradient-to-b from-gray-50 to-white py-12">
  <div class="w-full max-w-4xl p-6 bg-white rounded-2xl shadow-xl border border-gray-100">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-gray-900">Absen 
          <span id="tipeBadge" class="ml-3 inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold bg-gray-100 text-gray-700">
            {{ $mode ?? 'tidak diketahui' }}
          </span>
        </h1>
        <p class="mt-1 text-sm text-gray-500">Sistem absen RFID — otomatis deteksi kartu</p>
      </div>

      <div class="flex items-center space-x-3">
        <button id="toggleBtn" class="px-3 py-2 rounded-lg bg-indigo-600 text-white text-sm hover:bg-indigo-500 transition" title="Toggle mode">
          Toggle Mode
        </button>
      </div>
    </div>

    {{-- MAIN CARD: only status (camera removed) --}}
    <div id="card" class="rounded-xl p-6 bg-gradient-to-r from-white to-gray-50 border border-gray-100">
      {{-- STATUS AREA --}}
      <div id="statusArea" class="flex flex-col items-center justify-center py-10">
        @if(empty($nokartu))
          <div class="text-center">
            <div class="inline-flex items-center justify-center w-28 h-28 rounded-full bg-gradient-to-tr from-indigo-50 to-indigo-100 mb-4 animate-pulse">
              <svg class="w-12 h-12 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 11c0-3.866 3.134-7 7-7M12 11c0 3.866-3.134 7-7 7M12 11V3m0 8v8" />
              </svg>
            </div>
            <h3 class="text-lg font-semibold text-gray-800">Silakan Tempel Kartu RFID</h3>
            <p class="text-sm text-gray-500 mt-2">Tunggu hingga sistem mendeteksi kartu</p>
          </div>
        @else
          <div class="text-center">
            <h3 class="text-lg font-semibold text-indigo-700">Kartu terdeteksi ({{ $nokartu }})</h3>
            <p class="text-sm text-gray-500 mt-1">Memproses…</p>
          </div>
        @endif
      </div>
    </div>

    <div class="mt-6">
      <h3 class="text-sm font-semibold text-gray-700 mb-2">Rekap Absen Terakhir</h3>
      <div class="overflow-x-auto bg-white rounded shadow-sm border border-gray-100">
        <table class="min-w-full text-left text-xs">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-3 py-2">ID</th>
              <th class="px-3 py-2">Nama</th>
              <th class="px-3 py-2">Tanggal</th>
              <th class="px-3 py-2">Jam</th>
              <th class="px-3 py-2">Status</th>
            </tr>
          </thead>
          <tbody>
            @forelse($recentAbsensi as $a)
            <tr class="border-t">
              <td class="px-3 py-2">{{ $a->id }}</td>
              <td class="px-3 py-2">{{ $a->siswa?->nama ?? '—' }}</td>
              <td class="px-3 py-2">{{ $a->tanggal }}</td>
              <td class="px-3 py-2">{{ $a->jam }}</td>
              <td class="px-3 py-2">{{ $a->status }}</td>
            </tr>
            @empty
            <tr><td colspan="5" class="px-3 py-4 text-xs text-gray-500">Belum ada data absen.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <div class="mt-6 text-center text-xs text-gray-400">
      © 2025 MIMIGIDI
    </div>
  </div>
</div>

{{-- simplified script: camera & face-api removed --}}
<script>
  const tipeBadge = document.getElementById('tipeBadge');
  const statusArea = document.getElementById('statusArea');
  const toggleBtn = document.getElementById('toggleBtn');

  const pollUrl = "{{ url('/siswa/current-rfid') }}";
  const apiScanUrl = "{{ route('absen.scan') }}";
  const toggleUrl = "{{ route('tipes.toggle') }}";
  const csrf = "{{ csrf_token() }}";

  function showTipe(t) {
    t = (t || 'tidak diketahui').toLowerCase();
    tipeBadge.textContent = t.charAt(0).toUpperCase() + t.slice(1);
    tipeBadge.className = 'ml-3 inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold';
    if (t === 'masuk') {
      tipeBadge.classList.add('bg-green-100','text-green-800');
    } else if (t === 'pulang') {
      tipeBadge.classList.add('bg-blue-100','text-blue-800');
    } else {
      tipeBadge.classList.add('bg-gray-100','text-gray-700');
    }
  }

  showTipe("{{ $mode ?? 'tidak diketahui' }}");

  toggleBtn.addEventListener('click', async () => {
    toggleBtn.disabled = true;
    toggleBtn.textContent = 'Mengubah...';
    try {
      const res = await fetch(toggleUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'X-CSRF-TOKEN': csrf,
          'Accept': 'application/json'
        }
      });
      const json = await res.json().catch(()=>null);
      if (res.ok && json && json.success) {
        showTipe(json.tipe || (json.mode == 1 ? 'masuk' : 'pulang'));
      } else if (json && json.tipe) {
        showTipe(json.tipe);
      } else {
        alert((json && json.message) ? json.message : 'Gagal mengubah mode');
      }
    } catch (e) {
      console.error('toggle error', e);
      alert('Terjadi kesalahan saat mengubah mode (lihat console).');
    } finally {
      toggleBtn.disabled = false;
      toggleBtn.textContent = 'Toggle Mode';
    }
  });

  /* ---------------- Polling reader (simplified) ---------------- */
  let isProcessing = false;
  let lastNokartu = null;

  setInterval(async () => {
    if (isProcessing) return;
    try {
      const r = await fetch(pollUrl, { credentials: 'same-origin' });
      if (!r.ok) return;
      const j = await r.json().catch(()=>null);
      const nokartu = j ? j.nokartu : null;
      if (!nokartu) {
        lastNokartu = null;
        return;
      }
      if (nokartu === lastNokartu) return;
      lastNokartu = nokartu;

      isProcessing = true;
      statusArea.innerHTML = `<div class="text-center">
        <h3 class="text-lg font-semibold text-indigo-700">Kartu terdeteksi (${nokartu})</h3>
        <p class="text-sm text-gray-500 mt-1">Memproses…</p>
      </div>`;

      const post = await fetch(apiScanUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': csrf
        },
        body: JSON.stringify({ nokartu })
      });

      const payload = await post.json().catch(()=>null);

      if (post.ok && payload && payload.ok) {
        // langsung tampilkan hasil absen tanpa verifikasi wajah
        showTipe(payload.tipe || "{{ $mode ?? 'tidak diketahui' }}");
        statusArea.innerHTML = `<div class="text-center">
          <h3 class="text-2xl font-extrabold text-green-600">Absen Berhasil</h3>
          <p class="mt-2 text-lg font-semibold text-gray-800">${payload.nama}</p>
          <p class="mt-1 text-sm text-gray-600">Status: <span class="font-medium">${payload.status}</span> • Tipe: <span class="font-medium">${payload.tipe}</span></p>
          <p class="mt-2 text-xs text-gray-400">${payload.tanggal} • ${payload.jam}</p>
        </div>`;
      } else {
        const msg = (payload && payload.message) ? payload.message
                  : (!post.ok ? `Server responded ${post.status} ${post.statusText}` : 'Gagal memproses absen.');
        statusArea.innerHTML = `<div class="text-center">
          <h3 class="text-lg font-semibold text-red-600">${msg}</h3>
        </div>`;
      }

      setTimeout(() => {
        // reset UI and allow next card
        statusArea.innerHTML = `<div class="text-center">
          <div class="inline-flex items-center justify-center w-28 h-28 rounded-full bg-gradient-to-tr from-indigo-50 to-indigo-100 mb-4 animate-pulse">
            <svg class="w-12 h-12 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 11c0-3.866 3.134-7 7-7M12 11c0 3.866-3.134 7-7 7M12 11V3m0 8v8" />
            </svg>
          </div>
          <h3 class="text-lg font-semibold text-gray-800">Silakan Tempel Kartu RFID</h3>
          <p class="text-sm text-gray-500 mt-2">Tunggu hingga sistem mendeteksi kartu</p>
        </div>`;
        isProcessing = false;
        lastNokartu = null;
      }, 3000);

    } catch (e) {
      console.error('polling error', e);
      isProcessing = false;
      lastNokartu = null;
    }
  }, 1000);
</script>
@endsection
