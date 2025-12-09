{{-- resources/views/siswa/edit.blade.php --}}
@extends('layouts.app')

@section('title', 'Edit Siswa')
@section('subtitle', 'Perbarui data siswa dan/atau hubungkan kartu RFID')

@section('content')
<div class="max-w-4xl mx-auto">
  @if(session('success'))
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        Swal.fire({ icon: 'success', title: 'Berhasil!', text: '{{ session("success") }}', timer: 1800, showConfirmButton: false });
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

  <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    {{-- LEFT: Nokartu big card --}}
    <div class="md:col-span-1">
      <div id="card-nokartu" class="bg-white rounded-lg shadow p-6 flex flex-col items-center justify-center space-y-4">
        <div class="text-sm text-gray-500">NO KARTU (RFID)</div>
        <div id="nokartu-badge" class="text-2xl md:text-3xl font-mono font-semibold text-indigo-700 bg-indigo-50 px-6 py-3 rounded-lg">
          <!-- value injected oleh JS -->
          —
        </div>
        <div class="text-xs text-gray-400">Tempel kartu pada reader untuk merekam</div>
        <div id="nokartu-hint" class="text-sm text-gray-600 hidden">Kartu terbaca, silakan periksa lalu simpan.</div>
      </div>

      <div class="mt-4 space-y-2">
        <a href="{{ route('siswa.index') }}" class="block text-sm bg-white border rounded-lg p-3 hover:bg-gray-50">Daftar Siswa</a>
        <a href="{{ route('siswa.create') }}" class="block text-sm bg-white border rounded-lg p-3 hover:bg-gray-50">Tambah Siswa</a>
      </div>
    </div>

    {{-- RIGHT: Form --}}
    <div class="md:col-span-2">
      <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold mb-4">Form Edit Siswa</h3>

        <form id="siswa-form" action="{{ route('siswa.update', $siswa->id) }}" method="POST" class="space-y-4">
          @csrf
          @method('PUT')

          {{-- hidden field for nokartu --}}
          <input id="nokartu-hidden" type="hidden" name="nokartu" value="{{ old('nokartu', $siswa->nokartu ?? '') }}">

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700">NIS</label>
              <input autocomplete="off" type="text" name="nis" value="{{ old('nis', $siswa->nis) }}" class="mt-1 block w-full rounded border-gray-200 shadow-sm p-2" required>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700">Absen</label>
              <input type="text" name="absen" value="{{ old('absen', $siswa->absen) }}" class="mt-1 block w-full rounded border-gray-200 shadow-sm p-2" required>
            </div>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700">Nama</label>
            <input type="text" name="nama" value="{{ old('nama', $siswa->nama) }}" class="mt-1 block w-full rounded border-gray-200 shadow-sm p-2" required>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700">Kelas</label>
              <select name="kelas_id" class="mt-1 block w-full rounded border-gray-200 shadow-sm p-2" required>
                <option value="">Pilih Kelas</option>
                @foreach($kelas as $k)
                  <option value="{{ $k->id }}" {{ (old('kelas_id', $siswa->kelas_id) == $k->id) ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                @endforeach
              </select>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700">Jurusan</label>
              <select name="jurusan_id" class="mt-1 block w-full rounded border-gray-200 shadow-sm p-2" required>
                <option value="">Pilih Jurusan</option>
                @foreach($jurusan as $j)
                  <option value="{{ $j->id }}" {{ (old('jurusan_id', $siswa->jurusan_id) == $j->id) ? 'selected' : '' }}>{{ $j->nama_jurusan }}</option>
                @endforeach
              </select>
            </div>
          </div>

          <div class="flex items-center justify-between pt-4">
            <div class="text-sm text-gray-500">
              <span class="font-medium">Status kartu:</span>
              <span id="status-label" class="ml-2">Menunggu pembacaan</span>
            </div>

            <div class="flex items-center gap-3">
              <button id="submit-btn" type="submit" class="inline-flex items-center gap-2 bg-indigo-600 text-white px-4 py-2 rounded disabled:opacity-60">
                <svg id="btn-spinner" class="hidden animate-spin h-4 w-4" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>
                Simpan Perubahan
              </button>
              <a href="{{ route('siswa.index') }}" class="text-sm px-3 py-2 border rounded">Batal</a>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
  // initial nokartu dari server (bisa kosong)
  const initialNok = {!! json_encode(old('nokartu', $siswa->nokartu ?? '')) !!};

  let lastNok = initialNok || null;
  const nokBadge = document.getElementById('nokartu-badge');
  const nokHidden = document.getElementById('nokartu-hidden');
  const statusLabel = document.getElementById('status-label');
  const submitBtn = document.getElementById('submit-btn');
  const hint = document.getElementById('nokartu-hint');

  const setBadge = (nok) => {
    nokBadge.textContent = nok || '—';
    nokHidden.value = nok || '';
    if (nok) {
      statusLabel.textContent = 'Kartu terdeteksi';
      submitBtn.disabled = false;
      hint.classList.remove('hidden');
    } else {
      statusLabel.textContent = 'Menunggu pembacaan';
      // jika awalnya ada nilai (existing card), jangan disable
      if (!initialNok) submitBtn.disabled = true;
      hint.classList.add('hidden');
    }
  };

  // set initial
  setBadge(initialNok);

  const flashCard = () => {
    const el = document.getElementById('card-nokartu');
    el.classList.add('ring', 'ring-indigo-200');
    setTimeout(() => el.classList.remove('ring','ring-indigo-200'), 800);
  };

  async function updateRfid() {
    try {
      const res = await fetch("{{ route('rfid.current') }}");
      if (!res.ok) return;
      const data = await res.json();
      const nok = data.nokartu ?? '';

      if (nok !== lastNok) {
        lastNok = nok;
        setBadge(nok);
        flashCard();
      }
    } catch (err) {
      console.error('Gagal mengambil rfid', err);
    }
  }

  // polling setiap 1s
  setInterval(updateRfid, 1000);
  updateRfid();

  // prevent submit jika tidak ada nokartu dan tidak ada initialNok
  document.getElementById('siswa-form').addEventListener('submit', function(e){
    if (!nokHidden.value) {
      e.preventDefault();
      Swal.fire({ icon: 'warning', title: 'Kartu belum terbaca', text: 'Tempel kartu pada reader sebelum menyimpan.' });
    } else {
      document.getElementById('btn-spinner').classList.remove('hidden');
    }
  });
</script>
@endsection
