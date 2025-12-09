@extends('layouts.app')

@section('title', 'Input Siswa')
@section('subtitle', 'Daftarkan siswa baru dan hubungkan kartu RFID')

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
    .card-bg.force-theme .force-border {
      border-color: #e5e7eb !important;
    }

    .dark .card-bg.force-theme,
    .dark .card-bg.force-theme .force-bg,
    .dark .card-bg.force-theme table thead {
      background-color: #374151 !important;
      color: #e5e7eb !important;
    }
    .dark .card-bg.force-theme table tbody {
      background-color: #1f2937 !important; 
    }
    .dark .card-bg.force-theme .force-border {
      border-color: #4b5563 !important;
    }
  </style>

  @if(session('success'))
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        Swal.fire({ icon: 'success', title: 'Berhasil!', text: '{{ session("success") }}', timer: 2000, showConfirmButton: false });
      });
    </script>
  @endif

  @if($errors->any())
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        Swal.fire({ icon: 'error', title: 'Gagal!', text: '{{ $errors->first() }}' });
      });
    </script>
  @endif

  <div class="card-bg force-theme p-6 rounded-lg shadow-sm bg-white dark:bg-gray-700">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <div class="md:col-span-1">
        <div id="card-nokartu" class="force-bg force-border bg-white rounded-lg shadow p-6 flex flex-col items-center justify-center space-y-4">
          <div class="text-sm text-gray-500 dark:text-gray-400">NO KARTU (RFID)</div>
          <div id="nokartu-badge" class="text-2xl md:text-3xl font-mono font-semibold text-indigo-700 bg-indigo-50 px-6 py-3 rounded-lg">

          </div>
          <div class="text-xs text-gray-400 dark:text-gray-300">Tempel kartu pada reader untuk merekam</div>
          <div id="nokartu-hint" class="text-sm text-gray-600 dark:text-gray-300 hidden">Kartu terbaca, silakan lengkapi data dan simpan.</div>
        </div>

        <div class="mt-4 space-y-2">
          <a href="{{ route('rfid.logs.index') }}" target="_blank" class="block text-sm bg-white border force-border force-bg rounded-lg p-3 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-600">Lihat Log RFID</a>
          <a href="{{ route('siswa.index') }}" class="block text-sm bg-white border force-border force-bg rounded-lg p-3 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-600">Daftar Siswa</a>
        </div>
      </div>

      <div class="md:col-span-2">
        <div class="force-bg bg-white rounded-lg shadow p-6">
          <h3 class="text-lg font-semibold mb-4 text-gray-900 dark:text-gray-500">Form Input Siswa</h3>

          <form id="siswa-form" action="{{ route('siswa.store') }}" method="POST" class="space-y-4">
            @csrf

            <input id="nokartu-hidden" type="hidden" name="nokartu" value="{{ old('nokartu', $nokartu) }}">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">NIS</label>
                <input autocomplete="off" type="text" name="nis" value="{{ old('nis') }}" class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg" required>
                @error('nis') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Absen</label>
                <input type="text" name="absen" value="{{ old('absen') }}" class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg" required>
                @error('absen') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Nama</label>
              <input type="text" name="nama" value="{{ old('nama') }}" class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg" required>
              @error('nama') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Kelas</label>
                <select name="kelas_id" class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg" required>
                  <option value="">Pilih Kelas</option>
                  @foreach($kelas as $k)
                    <option value="{{ $k->id }}" {{ old('kelas_id') == $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                  @endforeach
                </select>
                @error('kelas_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Jurusan</label>
                <select name="jurusan_id" class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg" required>
                  <option value="">Pilih Jurusan</option>
                  @foreach($jurusan as $j)
                    <option value="{{ $j->id }}" {{ old('jurusan_id') == $j->id ? 'selected' : '' }}>{{ $j->nama_jurusan }}</option>
                  @endforeach
                </select>
                @error('jurusan_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
              </div>
            </div>

            <div class="flex items-center justify-between pt-4">
              <div class="text-sm text-gray-500 dark:text-gray-400">
                <span class="font-medium">Status kartu:</span>
                <span id="status-label" class="ml-2">Menunggu pembacaan</span>
              </div>

              <div class="flex items-center gap-3">
                <button id="submit-btn" type="submit" class="inline-flex items-center gap-2 bg-indigo-600 text-white px-4 py-2 rounded disabled:opacity-60" disabled>
                  <svg id="btn-spinner" class="hidden animate-spin h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                  </svg>
                  Simpan
                </button>
                <button type="reset" class="text-sm px-3 py-2 border rounded force-border force-bg">Reset</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div> {{-- end card-bg --}}
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  // debug: jika pernah force light sebelumnya, hapus nilai theme di localStorage agar toggle normal
  try { if (localStorage.getItem('theme') === 'light') localStorage.removeItem('theme'); } catch(e){}

  let lastNok = null;
  const nokBadge = document.getElementById('nokartu-badge');
  const nokHidden = document.getElementById('nokartu-hidden');
  const statusLabel = document.getElementById('status-label');
  const submitBtn = document.getElementById('submit-btn');
  const hint = document.getElementById('nokartu-hint');
  const lastLoggedAt = {}; // { nokartu: timestamp }
  const LOG_COOLDOWN_MS = 5000;

  const flashCard = () => {
    const el = document.getElementById('card-nokartu');
    el.classList.add('ring', 'ring-indigo-200');
    setTimeout(() => el.classList.remove('ring','ring-indigo-200'), 800);
  };

  async function sendLogToApi(nok) {
    if (!nok) return;
    const now = Date.now();
    if (lastLoggedAt[nok] && (now - lastLoggedAt[nok] < LOG_COOLDOWN_MS)) return;

    try {
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
      const res = await fetch("{{ route('rfid.logs.store') }}", {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken
        },
        credentials: 'same-origin',
        body: JSON.stringify({ nokartu: nok, source: 'web_form' })
      });

      const text = await res.text();
      console.log('POST /rfid/logs', res.status, text);

      if (res.ok) {
        lastLoggedAt[nok] = now;
        console.log('rfid logged', nok);
      } else {
        console.warn('rfid log failed', res.status, text);
      }
    } catch (err) {
      console.error('gagal log rfid', err);
    }
  }

  async function updateRfid() {
    try {
      const res = await fetch("{{ url('/rfid/current') }}");
      if (!res.ok) return;

      const data = await res.json();
      const nok = data.nokartu ?? '';

      if (nok !== lastNok) {
        const becameNew = (!lastNok && nok) || (lastNok && nok && lastNok !== nok);

        lastNok = nok;
        nokBadge.textContent = nok || '—';
        nokHidden.value = nok || '';

        if (nok) {
          statusLabel.textContent = 'Kartu terdeteksi';
          submitBtn.disabled = false;
          hint.classList.remove('hidden');
        } else {
          statusLabel.textContent = 'Menunggu pembacaan';
          submitBtn.disabled = true;
          hint.classList.add('hidden');
        }

        flashCard();
        if (becameNew) sendLogToApi(nok);
      }
    } catch (err) {
      console.error('Gagal mengambil rfid', err);
    }
  }

  setInterval(updateRfid, 1000);
  updateRfid();

  document.getElementById('siswa-form').addEventListener('submit', e => {
    if (!nokHidden.value) {
      e.preventDefault();
      Swal.fire({ icon: 'warning', title: 'Kartu belum terbaca', text: 'Tempel kartu pada reader sebelum menyimpan.' });
    } else {
      document.getElementById('btn-spinner').classList.remove('hidden');
    }
  });
});
</script>
@endsection
