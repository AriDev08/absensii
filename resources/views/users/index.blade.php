@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto mt-8">
  @if(session('success'))
    <div class="bg-green-100 border border-green-300 text-green-800 px-4 py-2 rounded mb-4">
      {{ session('success') }}
    </div>
  @endif

  <div class="flex items-center justify-between mb-4">
    <h1 class="text-2xl font-bold">Daftar Users</h1>
    <a href="{{ route('users.create') }}" class="px-4 py-2 bg-blue-600 text-white rounded shadow">Buat User</a>
  </div>

  <form method="GET" class="mb-4">
    <input type="text" name="q" value="{{ old('q', $q ?? '') }}" placeholder="Cari nama / email / username / jabatan"
           class="border rounded px-3 py-2 w-80" />
    <button type="submit" class="ml-2 px-3 py-2 border rounded">Cari</button>
  </form>

  <div class="bg-white shadow rounded overflow-hidden">
    <table class="min-w-full divide-y">
      <thead class="bg-gray-50">
        <tr>
          <th class="px-4 py-2 text-left text-sm font-medium">#</th>
          <th class="px-4 py-2 text-left text-sm font-medium">Username</th>
          <th class="px-4 py-2 text-left text-sm font-medium">Nama</th>
          <th class="px-4 py-2 text-left text-sm font-medium">Email</th>
          <th class="px-4 py-2 text-left text-sm font-medium">No WA</th>
          <th class="px-4 py-2 text-left text-sm font-medium">Role</th>
          <th class="px-4 py-2 text-left text-sm font-medium">Jabatan</th>
        </tr>
      </thead>
      <tbody class="bg-white divide-y">
        @forelse($users as $user)
          <tr>
            <td class="px-4 py-3 text-sm">{{ $user->id }}</td>
            <td class="px-4 py-3 text-sm">{{ $user->username ?? '-' }}</td>
            <td class="px-4 py-3 text-sm">{{ $user->name }}</td>
            <td class="px-4 py-3 text-sm">{{ $user->email ?? '-' }}</td>
            <td class="px-4 py-3 text-sm">{{ $user->no_wa ?? '-' }}</td>
            <td class="px-4 py-3 text-sm">{{ $user->role }}</td>
            <td class="px-4 py-3 text-sm">{{ $user->jabatan ?? '-' }}</td>
          </tr>
        @empty
          <tr>
            <td colspan="7" class="px-4 py-6 text-center text-sm text-gray-500">Belum ada user.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="mt-4">
    {{ $users->links() }}
  </div>
</div>
@endsection
