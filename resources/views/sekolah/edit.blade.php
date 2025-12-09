@extends('layouts.app')

@section('title', 'Edit Sekolah/Lokasi')
@section('page-title', 'Edit Sekolah/Lokasi')

@section('content')
<div class="max-w-3xl mx-auto bg-white rounded-xl p-6">
    <form action="{{ route('sekolah.update', $sekolah->id) }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-sm">Nama Lokasi *</label>
            <input type="text" name="name" required value="{{ old('name', $sekolah->name) }}" class="mt-1 block w-full rounded border p-2">
        </div>

        <div>
            <label class="block text-sm">Nama Sekolah</label>
            <input type="text" name="school_name" value="{{ old('school_name', $sekolah->school_name) }}" class="mt-1 block w-full rounded border p-2">
        </div>

        <div>
            <label class="block text-sm">Alamat</label>
            <textarea name="address" rows="3" class="mt-1 block w-full rounded border p-2">{{ old('address', $sekolah->address) }}</textarea>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm">Latitude</label>
                <input type="text" name="latitude" value="{{ old('latitude', $sekolah->latitude) }}" class="mt-1 block w-full rounded border p-2">
            </div>
            <div>
                <label class="block text-sm">Longitude</label>
                <input type="text" name="longitude" value="{{ old('longitude', $sekolah->longitude) }}" class="mt-1 block w-full rounded border p-2">
            </div>
        </div>

        <div>
            <label class="block text-sm">Radius (m)</label>
            <input type="number" name="radius" value="{{ old('radius', $sekolah->radius) }}" min="1" class="mt-1 block w-full rounded border p-2">
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm">SSID WiFi</label>
                <input type="text" name="wifi_ssid" value="{{ old('wifi_ssid', $sekolah->wifi_ssid) }}" class="mt-1 block w-full rounded border p-2">
            </div>
            <div>
                <label class="block text-sm">Password WiFi</label>
                <input type="text" name="wifi_password" value="{{ old('wifi_password', $sekolah->wifi_password) }}" class="mt-1 block w-full rounded border p-2">
            </div>
        </div>

        <div class="flex justify-end gap-2">
            <a href="{{ route('sekolah.index') }}" class="px-4 py-2 border rounded">Batal</a>
            <button type="submit" class="px-4 py-2 bg-brand-600 text-white rounded">Simpan</button>
        </div>
    </form>
</div>
@endsection
