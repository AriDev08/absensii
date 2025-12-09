
@extends('layouts.app')

@section('title', 'Input Lokasi')
@section('subtitle', 'Tambahkan lokasi baru (geofence)')

@section('content')
<div class="max-w-4xl mx-auto">
  <style>
    .card-bg.force-theme,
    .card-bg.force-theme .force-bg,
    .card-bg.force-theme table thead,
    .card-bg.force-theme table tbody { background-color: #ffffff !important; color: #111827 !important; }
    .card-bg.force-theme .force-border { border-color: #e5e7eb !important; }
    .dark .card-bg.force-theme, .dark .card-bg.force-theme .force-bg, .dark .card-bg.force-theme table thead { background-color: #374151 !important; color: #e5e7eb !important; }
    .dark .card-bg.force-theme table tbody { background-color: #1f2937 !important; }
    .dark .card-bg.force-theme .force-border { border-color: #4b5563 !important; }
  </style>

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

  <div class="card-bg force-theme p-6 rounded-lg shadow-sm bg-white dark:bg-gray-700">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-200">Form Input Lokasi</h3>
        <p class="text-sm text-gray-500 dark:text-gray-400">Masukkan nama lokasi, alamat, dan radius (meter).</p>
      </div>
      <div>
        <a href="{{ route('locations.index') }}" class="px-3 py-2 border rounded text-sm force-border force-bg">Kembali ke Daftar</a>
      </div>
    </div>

    <form action="{{ route('locations.store') }}" method="POST" class="space-y-4">
      @csrf

      <div>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Nama Lokasi</label>
        <input
          type="text"
          name="name"
          value="{{ old('name') }}"
          placeholder="Contoh: Kantor Pusat"
          class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg"
          maxlength="191"
          required
          autocomplete="off"
        >
        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Alamat</label>
        <textarea name="address" rows="3" class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg" required>{{ old('address') }}</textarea>
        @error('address') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        <div class="mt-2 flex gap-2">
          <button type="button" id="btn-geolocate" class="px-3 py-2 rounded bg-gray-100">Ambil Lokasi Saya</button>
          <button type="button" id="btn-geocode" class="px-3 py-2 rounded bg-gray-100">Cari Koordinat dari Alamat</button>
          <span id="statusText" class="text-xs text-gray-500"></span>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Latitude</label>
          <input type="text" name="latitude" id="latitude" value="{{ old('latitude') }}" class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg">
          @error('latitude') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Longitude</label>
          <input type="text" name="longitude" id="longitude" value="{{ old('longitude') }}" class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg">
          @error('longitude') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Radius (meter)</label>
          <input type="number" name="radius" value="{{ old('radius', 50) }}" min="1" class="mt-1 block w-full rounded p-2 shadow-sm border force-border force-bg" required>
          @error('radius') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
      </div>

      <div class="flex items-center justify-between pt-4">
        <div class="text-sm text-gray-500 dark:text-gray-400">
          <span class="font-medium">Catatan:</span> Pastikan koordinat valid jika ingin fitur verifikasi lokasi bekerja.
        </div>

        <div class="flex items-center gap-3">
          <button type="submit" class="inline-flex items-center gap-2 bg-indigo-600 text-white px-4 py-2 rounded">Simpan</button>
          <button type="reset" class="text-sm px-3 py-2 border rounded force-border force-bg">Reset</button>
        </div>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const statusText = document.getElementById('statusText');
  const btnGeolocate = document.getElementById('btn-geolocate');
  const btnGeocode = document.getElementById('btn-geocode');
  const latInput = document.getElementById('latitude');
  const lngInput = document.getElementById('longitude');

  async function reverseGeocode(lat, lng) {
    try {
      statusText.textContent = 'Mencari alamat...';
      const res = await fetch(`https://nominatim.openstreetmap.org/reverse?lat=${lat}&lon=${lng}&format=json`);
      const data = await res.json();
      statusText.textContent = 'Alamat didapat.';
      return data?.display_name || '';
    } catch (e) {
      console.error(e);
      statusText.textContent = 'Gagal reverse geocode.';
      return '';
    }
  }

  btnGeolocate?.addEventListener('click', async () => {
    try {
      statusText.textContent = 'Mengambil lokasi...';
      const pos = await new Promise((resolve, reject) => {
        if (!navigator.geolocation) return reject(new Error('Geolocation tidak didukung'));
        navigator.geolocation.getCurrentPosition(p => resolve(p.coords), err => reject(err), { enableHighAccuracy: true, timeout: 10000 });
      });
      latInput.value = pos.latitude;
      lngInput.value = pos.longitude;
      const addr = await reverseGeocode(pos.latitude, pos.longitude);
      if (addr) alert('Alamat terdeteksi: ' + addr);
      statusText.textContent = 'Lokasi terisi.';
    } catch (e) {
      console.error(e);
      statusText.textContent = 'Gagal mengambil lokasi.';
      Swal.fire({ icon: 'error', title: 'Gagal', text: 'Gagal mengambil lokasi. Pastikan izin lokasi diaktifkan.' });
    }
  });

  btnGeocode?.addEventListener('click', async () => {
    const addr = document.querySelector('textarea[name="address"]').value;
    if (!addr || addr.trim().length === 0) { Swal.fire({ icon: 'warning', title: 'Isi alamat', text: 'Isi alamat terlebih dahulu.' }); return; }
    try {
      statusText.textContent = 'Mencari koordinat...';
      const q = encodeURIComponent(addr);
      const res = await fetch(`https://nominatim.openstreetmap.org/search?q=${q}&format=json&limit=1`);
      const data = await res.json();
      if (data?.length) {
        latInput.value = data[0].lat;
        lngInput.value = data[0].lon;
        statusText.textContent = 'Koordinat ditemukan.';
      } else {
        statusText.textContent = 'Koordinat tidak ditemukan.';
        Swal.fire({ icon: 'warning', title: 'Tidak ditemukan', text: 'Koordinat tidak ditemukan. Coba perjelas alamat.' });
      }
    } catch (e) {
      console.error(e);
      statusText.textContent = 'Gagal geocode.';
      Swal.fire({ icon: 'error', title: 'Gagal', text: 'Gagal mencari koordinat dari alamat.' });
    }
  });
});
</script>

@endsection
