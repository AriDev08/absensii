{{-- resources/views/violations/create.blade.php --}}
@extends('layouts.app')

@section('title', 'Tambah Pelanggaran')
@section('subtitle', 'Catat pelanggaran siswa — filter siswa berdasarkan kelas')

@section('content')
<div class="max-w-3xl mx-auto">
  <style>
    .card-bg.force-theme, .card-bg.force-theme .force-bg { background-color:#fff !important; color:#111827 !important; }
    .card-bg.force-theme .force-border { border-color: #e5e7eb !important; }
    .dark .card-bg.force-theme, .dark .card-bg.force-theme .force-bg { background-color:#374151 !important; color:#e5e7eb !important; }
  </style>

  <div class="card-bg force-theme p-6 rounded-lg shadow-sm bg-white dark:bg-gray-700">
    <div class="mb-4">
      <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Tambah Pelanggaran</h2>
      <p class="text-sm text-gray-500 dark:text-gray-400">Pilih kelas untuk memfilter daftar siswa.</p>
    </div>

    <form id="createViolationForm" action="{{ route('violations.store') }}" method="POST" class="space-y-4">
      @csrf

      <div>
        <label class="block text-sm font-medium">Kelas (filter)</label>
        <select id="filter_kelas" class="mt-1 block w-full rounded p-2 force-border force-bg">
          <option value="">-- Pilih Kelas (opsional) --</option>
          @foreach($kelas as $k)
            <option value="{{ $k->id }}" {{ (old('kelas_id') == $k->id) ? 'selected' : '' }}>
              {{ $k->nama_kelas }}
            </option>
          @endforeach
        </select>
        <p class="text-xs text-gray-500 mt-1">Jika kelas dipilih, daftar siswa akan terfilter sesuai kelas.</p>
      </div>

      <div>
        <label class="block text-sm font-medium">Siswa *</label>
        <select name="siswa_id" id="siswa_id" required class="mt-1 block w-full rounded p-2 force-border force-bg">
          <option value="">-- pilih siswa --</option>
          {{-- jika controller mengirim students (mis. saat preselect), tampilkan --}}
          @if(!empty($students) && $students->count())
            @foreach($students as $st)
              <option value="{{ $st->id }}"
                @if(isset($selectedSiswa) && $selectedSiswa->id == $st->id) selected @endif>
                {{ $st->nama }} — {{ $st->nis }}
              </option>
            @endforeach
          @endif
        </select>
      </div>

      <div>
        <label class="block text-sm font-medium">Pelanggaran / Peraturan *</label>
        <select name="rule_id" id="rule_id" required class="mt-1 block w-full rounded p-2 force-border force-bg">
          <option value="">-- pilih pelanggaran --</option>
          @foreach($rules as $r)
            <option value="{{ $r->id }}" data-points="{{ $r->points }}">{{ $r->name }} — {{ $r->points }} poin</option>
          @endforeach
        </select>
      </div>

      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium">Points (Preview)</label>
          <input id="points_preview" type="text" readonly class="mt-1 block w-full rounded p-2 force-border force-bg" placeholder="Pilih pelanggaran untuk melihat poin">
        </div>

        <div>
          <label class="block text-sm font-medium">Tanggal Kejadian</label>
          <input type="datetime-local" name="occurred_at" id="occurred_at" class="mt-1 block w-full rounded p-2 force-border force-bg"
                 value="{{ \Carbon\Carbon::now()->format('Y-m-d\TH:i') }}" />
        </div>
      </div>

      <div>
        <label class="block text-sm font-medium">Catatan</label>
        <textarea name="notes" rows="3" class="mt-1 block w-full rounded p-2 force-border force-bg">{{ old('notes') }}</textarea>
      </div>

      <div class="flex justify-end gap-2">
        <a href="{{ route('violations.index') }}" class="px-4 py-2 border rounded force-border force-bg">Batal</a>
        <button id="btnSimpan" type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded">Simpan</button>
      </div>
    </form>
  </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
  const csrfToken = '{{ csrf_token() }}';
  const filterKelas = document.getElementById('filter_kelas');
  const siswaSelect = document.getElementById('siswa_id');
  const ruleSelect = document.getElementById('rule_id');
  const ptsInput = document.getElementById('points_preview');

  // preview points
  ruleSelect?.addEventListener('change', function(){
    const opt = this.options[this.selectedIndex];
    const pts = opt?.dataset?.points ?? '';
    ptsInput.value = pts ? pts + ' poin' : '';
  });

  // when kelas changed -> fetch students (AJAX) using simple endpoint
  filterKelas?.addEventListener('change', async function(){
    const kelasId = this.value;
    siswaSelect.innerHTML = '<option value="">-- memuat siswa --</option>';
    if (!kelasId) {
      siswaSelect.innerHTML = '<option value="">-- pilih siswa --</option>';
      return;
    }

    try {
      // Build URL relative to app base. Example: /kelas/3/students-simple
      const url = '{{ url('') }}' + '/kelas/' + encodeURIComponent(kelasId) + '/students-simple';

      const resp = await fetch(url, {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin' // important: send cookies/session for auth
      });

      if (!resp.ok) {
        const txt = await resp.text();
        console.error('Fetch error status', resp.status, txt);
        throw new Error('HTTP ' + resp.status);
      }

      const json = await resp.json();

      if (!json.ok) {
        console.error('API returned ok:false', json);
        throw new Error(json.message || 'Gagal ambil siswa dari server');
      }

      const data = json.data ?? [];
      siswaSelect.innerHTML = '<option value="">-- pilih siswa --</option>';
      for (const s of data) {
        const opt = document.createElement('option');
        opt.value = s.id;
        opt.textContent = s.nama + ' — ' + (s.nis ?? '');
        siswaSelect.appendChild(opt);
      }
    } catch (err) {
      console.error('fetch kelas/students-simple error', err);
      siswaSelect.innerHTML = '<option value="">-- gagal memuat siswa --</option>';
      alert('Gagal ambil daftar siswa untuk kelas ini. Cek console (F12) untuk detail.');
    }
  });

  // progressive AJAX submit
  const form = document.getElementById('createViolationForm');
  form?.addEventListener('submit', async function(e){
    e.preventDefault();
    const btn = document.getElementById('btnSimpan');
    btn.disabled = true;
    btn.textContent = 'Menyimpan...';
    const data = new FormData(form);
    try {
      const resp = await fetch(form.action, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        credentials: 'same-origin',
        body: data
      });

      if (resp.status === 422) {
        const json = await resp.json();
        const first = json.errors ? Object.values(json.errors)[0][0] : (json.message ?? 'Validasi error');
        alert(first);
        btn.disabled = false;
        btn.textContent = 'Simpan';
        return;
      }

      if (!resp.ok) throw new Error('HTTP '+resp.status);
      const json = await resp.json();
      if (json.success) {
        alert('Pelanggaran berhasil dicatat.');
        window.location.href = "{{ route('violations.index') }}";
      } else {
        alert(json.message || 'Gagal menyimpan.');
        btn.disabled = false;
        btn.textContent = 'Simpan';
      }
    } catch (err) {
      console.error(err);
      alert('Terjadi kesalahan saat menyimpan (cek console).');
      btn.disabled = false;
      btn.textContent = 'Simpan';
    }
  });
});
</script>
@endpush
@endsection
