{{-- resources/views/attendances/create.blade.php --}}
@extends('layouts.app')

@section('title', 'Tambah Absensi')
@section('subtitle', 'Isi data absensi — gunakan lokasi perangkat atau cari koordinat, jam diisi otomatis dari jadwal kelas')

@section('content')
<div class="max-w-3xl mx-auto">

  <style>
    .card-bg.force-theme,
    .card-bg.force-theme .force-bg { background-color: #ffffff !important; color:#111827 !important; }
    .card-bg.force-theme .force-border { border-color: #e5e7eb !important; }
    .dark .card-bg.force-theme, .dark .card-bg.force-theme .force-bg { background-color:#374151 !important; color:#e5e7eb !important; }
  </style>

  <div class="card-bg force-theme p-6 rounded-lg shadow-sm bg-white dark:bg-gray-700">

    <div class="mb-4">
      <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Tambah Absensi</h2>
      <p class="text-sm text-gray-500 dark:text-gray-400">Pilih siswa, lalu gunakan tombol untuk mengisi lokasi / jam otomatis.</p>
    </div>

    <form id="createForm" action="{{ route('attendances.store') }}" method="POST" class="space-y-4">
      @csrf

      <div>
        <label class="block text-sm font-medium">Siswa / User *</label>
        <select id="userSelect" name="user_id" required class="mt-1 block w-full rounded p-2 force-border force-bg">
          <option value="">Pilih siswa</option>
          @foreach($users as $u)
            <option value="{{ $u->id }}" {{ old('user_id') == $u->id ? 'selected' : '' }}>
              {{ $u->name }} @if(isset($u->kelas)) ({{ $u->kelas->nama_kelas ?? '' }}) @endif
            </option>
          @endforeach
        </select>
      </div>

      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium">Tanggal</label>
          <input id="date" type="date" name="date" required value="{{ old('date', date('Y-m-d')) }}" class="mt-1 block w-full rounded p-2 force-border force-bg">
        </div>

        <div>
          <label class="block text-sm font-medium">Status</label>
          <select name="status" class="mt-1 block w-full rounded p-2 force-border force-bg">
            <option value="">-</option>
            <option value="hadir" {{ old('status')=='hadir'?'selected':'' }}>Hadir</option>
            <option value="telat" {{ old('status')=='telat'?'selected':'' }}>Telat</option>
            <option value="pulang" {{ old('status')=='pulang'?'selected':'' }}>Pulang</option>
            <option value="izin" {{ old('status')=='izin'?'selected':'' }}>Izin</option>
            <option value="sakit" {{ old('status')=='sakit'?'selected':'' }}>Sakit</option>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium">Jam Masuk (HH:MM)</label>
          <div class="flex gap-2 mt-1">
            <input id="check_in_time" type="time" name="check_in_time" class="flex-1 rounded p-2 force-border force-bg" value="{{ old('check_in_time') }}">
            <button type="button" class="px-3 py-2 border rounded" onclick="setNow('check_in_time')">Now</button>
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium">Jam Pulang (HH:MM)</label>
          <div class="flex gap-2 mt-1">
            <input id="check_out_time" type="time" name="check_out_time" class="flex-1 rounded p-2 force-border force-bg" value="{{ old('check_out_time') }}">
            <button type="button" class="px-3 py-2 border rounded" onclick="setNow('check_out_time')">Now</button>
          </div>
        </div>
      </div>

      <div>
        <small id="schedule-note" class="text-sm text-gray-500 block mb-2">
          Jam masuk/pulang akan otomatis diisi dari jadwal kelas saat memilih siswa.
        </small>
        <div class="flex gap-2">
          <button type="button" id="btnUseSchedule" class="px-3 py-2 border rounded force-border force-bg">Gunakan Jadwal</button>
          <button type="button" id="btnUseLocation" class="px-3 py-2 border rounded force-border force-bg">Gunakan Lokasi Perangkat</button>
          <button type="button" id="btnGeocode" class="px-3 py-2 border rounded force-border force-bg">Cari Koordinat dari Alamat</button>
          <button type="button" id="btnOpenMaps" class="px-3 py-2 border rounded force-border force-bg">Buka di Google Maps</button>
        </div>
      </div>

      <div>
        <label class="block text-sm font-medium">Location / Alamat (opsional)</label>
        <textarea id="location_name" name="location_name" rows="2" class="mt-1 block w-full rounded p-2 force-border force-bg">{{ old('location_name') }}</textarea>
      </div>

      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium">Check-in Lat</label>
          <input id="check_in_lat" type="text" name="check_in_lat" value="{{ old('check_in_lat') }}" class="mt-1 block w-full rounded p-2 force-border force-bg" placeholder="mis. -6.200000">
        </div>
        <div>
          <label class="block text-sm font-medium">Check-in Lng</label>
          <input id="check_in_lng" type="text" name="check_in_lng" value="{{ old('check_in_lng') }}" class="mt-1 block w-full rounded p-2 force-border force-bg" placeholder="mis. 106.816666">
        </div>
      </div>

      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium">Check-out Lat</label>
          <input id="check_out_lat" type="text" name="check_out_lat" value="{{ old('check_out_lat') }}" class="mt-1 block w-full rounded p-2 force-border force-bg" placeholder="">
        </div>
        <div>
          <label class="block text-sm font-medium">Check-out Lng</label>
          <input id="check_out_lng" type="text" name="check_out_lng" value="{{ old('check_out_lng') }}" class="mt-1 block w-full rounded p-2 force-border force-bg" placeholder="">
        </div>
      </div>

      <div>
        <label class="block text-sm font-medium">Alasan (opsional)</label>
        <input id="reason" type="text" name="reason" value="{{ old('reason') }}" class="mt-1 block w-full rounded p-2 force-border force-bg">
      </div>

      <div class="flex justify-end gap-2">
        <a href="{{ route('attendances.index') }}" class="px-4 py-2 border rounded">Batal</a>
        <button id="btnSimpan" type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded">Simpan</button>
      </div>
    </form>

  </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const userSelect = document.getElementById('userSelect');
  const btnUseSchedule = document.getElementById('btnUseSchedule');
  const btnUseLocation = document.getElementById('btnUseLocation');
  const btnGeocode = document.getElementById('btnGeocode');
  const btnMaps = document.getElementById('btnOpenMaps');
  const scheduleNote = document.getElementById('schedule-note');

  const dateInput = document.getElementById('date');
  const latIn = document.getElementById('check_in_lat');
  const lngIn = document.getElementById('check_in_lng');
  const latOut = document.getElementById('check_out_lat');
  const lngOut = document.getElementById('check_out_lng');
  const addrInput = document.getElementById('location_name');
  const ciInput = document.getElementById('check_in_time');
  const coInput = document.getElementById('check_out_time');

  // helper set Now
  window.setNow = function(inputId){
    const now = new Date();
    const hh = String(now.getHours()).padStart(2, '0');
    const mm = String(now.getMinutes()).padStart(2, '0');
    const el = document.getElementById(inputId);
    if (el) el.value = hh + ':' + mm;
  };

  // ambil jadwal dari server untuk user terpilih
  async function fillScheduleDefaultsForUser(userId) {
    if (!userId) {
      scheduleNote.innerText = 'Pilih siswa untuk mengambil jadwal.';
      return;
    }
    scheduleNote.innerText = 'Mencari jadwal...';
    try {
      const url = "{{ route('attendances.schedule-default') }}?user_id=" + encodeURIComponent(userId);
      const resp = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }});
      const data = await resp.json();
      if (!data || !data.success) {
        scheduleNote.innerText = data?.message ?? 'Tidak ada jadwal tersedia.';
        return;
      }
      if (data.jam_mulai && (!ciInput.value || ciInput.value.trim()==='')) ciInput.value = data.jam_mulai;
      if (data.jam_selesai && (!coInput.value || coInput.value.trim()==='')) coInput.value = data.jam_selesai;
      scheduleNote.innerText = 'Diisi dari jadwal kelas (' + (data.hari ?? '') + ').';
    } catch (err) {
      console.error('Gagal ambil schedule defaults', err);
      scheduleNote.innerText = 'Gagal mengambil jadwal.';
    }
  }

  userSelect?.addEventListener('change', function(){ fillScheduleDefaultsForUser(this.value); });

  // tombol gunakan jadwal manual
  btnUseSchedule?.addEventListener('click', function(){
    const uid = userSelect.value;
    if (!uid) { scheduleNote.innerText = 'Pilih siswa terlebih dahulu.'; return; }
    fillScheduleDefaultsForUser(uid);
  });

  // tombol geolocation -> isi lat/lng & reverse geocode ke location_name
  btnUseLocation?.addEventListener('click', function(){
    scheduleNote.innerText = 'Mengambil lokasi perangkat...';
    if (!navigator.geolocation) {
      scheduleNote.innerText = 'Geolocation tidak didukung di browser ini.';
      return;
    }
    navigator.geolocation.getCurrentPosition(async (pos) => {
      const lat = pos.coords.latitude.toFixed(7);
      const lon = pos.coords.longitude.toFixed(7);
      if (!latIn.value) latIn.value = lat;
      if (!lngIn.value) lngIn.value = lon;
      if (!latOut.value) latOut.value = lat;
      if (!lngOut.value) lngOut.value = lon;

      scheduleNote.innerText = 'Mencari alamat...';
      try {
        const res = await fetch(`https://nominatim.openstreetmap.org/reverse?lat=${lat}&lon=${lon}&format=json`);
        const data = await res.json();
        if (data?.display_name) { addrInput.value = data.display_name; scheduleNote.innerText = 'Alamat diisi.'; }
        else scheduleNote.innerText = 'Alamat tidak ditemukan.';
      } catch (e) {
        console.error(e);
        scheduleNote.innerText = 'Gagal reverse geocoding.';
      }
    }, (err) => {
      console.error(err);
      scheduleNote.innerText = err.code === 1 ? 'Izin lokasi ditolak.' : 'Gagal mendapatkan lokasi.';
    }, { enableHighAccuracy:true, timeout:15000 });
  });

  // tombol geocode dari address -> isi lat/lng
  btnGeocode?.addEventListener('click', async function(){
    const q = addrInput.value?.trim();
    if (!q) { scheduleNote.innerText = 'Isi alamat/lokasi terlebih dahulu.'; return; }
    scheduleNote.innerText = 'Mencari koordinat...';
    try {
      const res = await fetch(`https://nominatim.openstreetmap.org/search?q=${encodeURIComponent(q)}&format=json&limit=1`);
      const items = await res.json();
      if (items?.length) {
        const lat = parseFloat(items[0].lat).toFixed(7);
        const lon = parseFloat(items[0].lon).toFixed(7);
        latIn.value = lat; lngIn.value = lon;
        latOut.value = lat; lngOut.value = lon;
        scheduleNote.innerText = 'Koordinat ditemukan.';
      } else {
        scheduleNote.innerText = 'Koordinat tidak ditemukan.';
      }
    } catch (e) {
      console.error(e);
      scheduleNote.innerText = 'Gagal mencari koordinat.';
    }
  });

  // buka di google maps
  btnMaps?.addEventListener('click', function(){
    const lat = latIn.value?.trim();
    const lon = lngIn.value?.trim();
    const addr = addrInput.value?.trim();
    let url = 'https://www.google.com/maps/search/?api=1&query=';
    if (lat && lon) url += encodeURIComponent(`${lat},${lon}`);
    else if (addr) url += encodeURIComponent(addr);
    else { scheduleNote.innerText = 'Isi alamat atau koordinat.'; return; }
    window.open(url, '_blank');
  });

  // optional: auto-fill jadwal saat load jika ada user dipilih
  if (userSelect && userSelect.value) {
    fillScheduleDefaultsForUser(userSelect.value);
  }
});
</script>
@endpush

@endsection
