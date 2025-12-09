{{-- resources/views/attendances/create.blade.php --}}
@extends('layouts.app')

@section('title', 'Buat Absensi (otomatis per kelas)')
@section('subtitle', 'Form membuat absensi untuk seluruh siswa di kelas Anda — jadwal & lokasi otomatis')

@section('content')
<div class="max-w-3xl mx-auto">

  <div class="card-bg force-theme p-6 rounded-lg shadow-sm bg-white dark:bg-gray-700">
    @if(session('success'))
      <div class="mb-3 p-3 bg-green-50 text-green-800 rounded">{{ session('success') }}</div>
    @endif
    @if($errors->any())
      <div class="mb-3 p-3 bg-red-50 text-red-800 rounded">
        <ul class="mb-0">@foreach($errors->all() as $err) <li>{{ $err }}</li> @endforeach</ul>
      </div>
    @endif

    @if(!empty($error))
      <div class="mb-3 p-3 bg-yellow-50 text-yellow-800 rounded">{{ $error }}</div>
    @endif

    <h3 class="mb-2 text-lg font-semibold">Kelas Anda</h3>

    @if($kelas)
      <div class="mb-3">
        <strong>{{ $kelas->nama_kelas ?? '—' }}</strong>
        <div class="text-sm text-gray-600 mt-1">{{ $students->count() }} siswa terdaftar di kelas ini.</div>
      </div>
    @else
      <div class="mb-3">
        <em>Tidak ada kelas terdeteksi untuk akun Anda. Pastikan akun dihubungkan ke kelas.</em>
      </div>
    @endif

    <form id="createForm" action="{{ route('attendances.store') }}" method="POST">
      @csrf

      {{-- tanggal otomatis --}}
      <div class="mb-3">
        <label class="block text-sm font-medium">Tanggal</label>
        <input type="date" name="date" value="{{ date('Y-m-d') }}" disabled class="mt-1 block w-full rounded p-2 force-border force-bg">
      </div>

      {{-- jam dari jadwal (readonly) --}}
      <div class="grid grid-cols-2 gap-4 mb-3">
        <div>
          <label class="block text-sm font-medium">Jam Masuk (dari jadwal)</label>
          <input id="jamMasuk" type="text" value="{{ $jam_mulai ?? '-' }}" readonly class="mt-1 block w-full rounded p-2 force-border force-bg">
        </div>
        <div>
          <label class="block text-sm font-medium">Jam Pulang (dari jadwal)</label>
          <input id="jamPulang" type="text" value="{{ $jam_selesai ?? '-' }}" readonly class="mt-1 block w-full rounded p-2 force-border force-bg">
        </div>
      </div>

      {{-- lokasi otomatis --}}
      <div class="mb-3">
        <label class="block text-sm font-medium">Lokasi (otomatis dari perangkat)</label>
        <div class="flex gap-2 mt-1">
          <button type="button" id="btnUseLocation" class="px-3 py-2 border rounded">Gunakan Lokasi Saya</button>
          <button type="button" id="btnRefreshNearest" class="px-3 py-2 border rounded">Refresh Sekolah Terdekat</button>
        </div>
        <p id="locationStatus" class="mt-2 text-sm text-gray-500">Lat/Lng akan otomatis diisi.</p>
      </div>

      <div class="grid grid-cols-2 gap-4 mb-3">
        <div>
          <label class="block text-sm font-medium">Latitude</label>
          <input id="check_in_lat" name="check_in_lat" type="text" readonly class="mt-1 block w-full rounded p-2 force-border force-bg">
        </div>
        <div>
          <label class="block text-sm font-medium">Longitude</label>
          <input id="check_in_lng" name="check_in_lng" type="text" readonly class="mt-1 block w-full rounded p-2 force-border force-bg">
        </div>
      </div>

      <div class="grid grid-cols-2 gap-4 mb-3">
        <div>
          <label class="block text-sm font-medium">Radius Sekolah (m)</label>
          <input id="school_radius" name="nearest_school_radius" type="text" readonly class="mt-1 block w-full rounded p-2 force-border force-bg">
        </div>
        <div>
          <label class="block text-sm font-medium">Jarak ke Sekolah (m)</label>
          <input id="distance_m" name="distance_m" type="text" readonly class="mt-1 block w-full rounded p-2 force-border force-bg">
        </div>
      </div>

      {{-- hidden sekolah id --}}
      <input id="nearest_school_id" type="hidden" name="nearest_school_id" value="">

      <div class="mb-3">
        <label class="block text-sm font-medium">Location name (optional)</label>
        <input id="location_name" name="location_name" type="text" class="mt-1 block w-full rounded p-2 force-border force-bg">
      </div>

      <div class="mb-3">
        <label class="block text-sm font-medium">Alasan (optional)</label>
        <input id="reason" name="reason" type="text" class="mt-1 block w-full rounded p-2 force-border force-bg">
      </div>

      <div class="flex justify-end gap-2">
        <a href="{{ route('attendances.index') }}" class="px-4 py-2 border rounded">Batal</a>
        <button id="btnSubmit" type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded">Buat Absensi untuk Kelas</button>
      </div>
    </form>

    <div class="mt-4 text-sm text-gray-600">
      <strong>Preview siswa (server-side):</strong>
      <ul class="mt-2">
        @foreach($students as $s)
          <li>{{ $s->nama }} @if(!$s->user_id) <em>(tidak punya user_id)</em> @endif</li>
        @endforeach
      </ul>
    </div>
  </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
  const btnUseLocation = document.getElementById('btnUseLocation');
  const btnRefreshNearest = document.getElementById('btnRefreshNearest');
  const latInput = document.getElementById('check_in_lat');
  const lngInput = document.getElementById('check_in_lng');
  const status = document.getElementById('locationStatus');
  const schoolRadius = document.getElementById('school_radius');
  const distanceM = document.getElementById('distance_m');
  const nearestSchoolId = document.getElementById('nearest_school_id');

  // automatically try to fetch location on load
  if (navigator.geolocation) {
    status.innerText = 'Mencoba mengambil lokasi perangkat...';
    navigator.geolocation.getCurrentPosition(async (pos) => {
      const lat = pos.coords.latitude.toFixed(7);
      const lng = pos.coords.longitude.toFixed(7);
      latInput.value = lat;
      lngInput.value = lng;
      status.innerText = 'Lokasi terisi. Mencari sekolah terdekat...';
      await fetchNearestSchool(lat, lng);
    }, (err) => {
      status.innerText = 'Gagal mendapatkan lokasi: ' + (err.message || err.code);
    }, { enableHighAccuracy:true, timeout:15000 });
  } else {
    status.innerText = 'Browser tidak mendukung Geolocation.';
  }

  btnUseLocation?.addEventListener('click', function(){
    if (!navigator.geolocation) { status.innerText = 'Geolocation tidak didukung.'; return; }
    status.innerText = 'Mengambil lokasi perangkat...';
    navigator.geolocation.getCurrentPosition(async (pos) => {
      const lat = pos.coords.latitude.toFixed(7);
      const lng = pos.coords.longitude.toFixed(7);
      latInput.value = lat;
      lngInput.value = lng;
      status.innerText = 'Lokasi terisi. Mencari sekolah terdekat...';
      await fetchNearestSchool(lat, lng);
    }, (err) => {
      status.innerText = 'Gagal mendapatkan lokasi: ' + (err.message || err.code);
    }, { enableHighAccuracy:true, timeout:15000 });
  });

  btnRefreshNearest?.addEventListener('click', async function(){
    const lat = latInput.value;
    const lng = lngInput.value;
    if (!lat || !lng) { status.innerText = 'Isi terlebih dahulu lat/lng (gunakan tombol Lokasi).'; return; }
    status.innerText = 'Mencari sekolah terdekat...';
    await fetchNearestSchool(lat, lng);
  });

  async function fetchNearestSchool(lat, lng) {
    try {
      const url = "{{ route('attendances.nearest-school') }}?lat=" + encodeURIComponent(lat) + "&lng=" + encodeURIComponent(lng);
      const resp = await fetch(url, { headers: {'X-Requested-With':'XMLHttpRequest'}});
      const data = await resp.json();
      if (!data || !data.success) {
        status.innerText = data?.message ?? 'Tidak menemukan sekolah terdekat.';
        schoolRadius.value = '';
        distanceM.value = '';
        nearestSchoolId.value = '';
        return;
      }
      const n = data.nearest;
      schoolRadius.value = n.radius ?? '';
      distanceM.value = data.distance_m ?? '';
      nearestSchoolId.value = n.id ?? '';
      status.innerText = 'Sekolah terdekat: ' + (n.name ?? '—') + ' (radius ' + (n.radius ?? '-') + ' m).';
    } catch (e) {
      console.error(e);
      status.innerText = 'Gagal mencari sekolah terdekat.';
    }
  }
});
</script>
@endpush

@endsection
