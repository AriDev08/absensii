@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto mt-8 bg-white p-6 rounded shadow">
  <h2 class="text-xl font-bold mb-4">Buat User Baru</h2>

  @if ($errors->any())
    <div class="mb-4">
      <ul class="list-disc list-inside text-red-600">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form action="{{ route('users.store') }}" method="POST">
    @csrf

    <div class="mb-3">
      <label class="block text-sm font-medium">Username</label>
      <input type="text" name="username" value="{{ old('username') }}" class="w-full border rounded px-3 py-2" />
    </div>

    <div class="mb-3">
      <label class="block text-sm font-medium">Nama <span class="text-red-500">*</span></label>
      <input type="text" name="name" value="{{ old('name') }}" required class="w-full border rounded px-3 py-2" />
    </div>

    <div class="mb-3">
      <label class="block text-sm font-medium">Email</label>
      <input type="email" name="email" value="{{ old('email') }}" class="w-full border rounded px-3 py-2" />
    </div>

    <div class="mb-3">
      <label class="block text-sm font-medium">No WA</label>
      <input type="text" name="no_wa" value="{{ old('no_wa') }}" class="w-full border rounded px-3 py-2" />
    </div>

    <div class="mb-3">
      <label class="block text-sm font-medium">Role</label>
      <select name="role" class="w-full border rounded px-3 py-2">
        @foreach($roles as $role)
          <option value="{{ $role }}" {{ old('role') == $role ? 'selected' : '' }}>{{ ucfirst($role) }}</option>
        @endforeach
      </select>
    </div>

    <div class="mb-3">
      <label class="block text-sm font-medium">Jabatan</label>
      <input type="text" name="jabatan" value="{{ old('jabatan') }}" placeholder="Contoh: Wali Kelas / Guru Matematika"
             class="w-full border rounded px-3 py-2" />
      <p class="text-xs text-gray-500 mt-1">Masukkan jabatan langsung di sini (string), tidak pakai tabel terpisah.</p>
    </div>

    <div class="mb-4">
      <label class="block text-sm font-medium">Password (biarkan kosong untuk dibuat otomatis)</label>
      <input type="password" name="password" class="w-full border rounded px-3 py-2" />
    </div>

    <div class="flex items-center gap-3">
      <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded">Simpan</button>
      <a href="{{ route('users.index') }}" class="px-4 py-2 border rounded">Batal</a>
    </div>
  </form>
</div>
@endsection
