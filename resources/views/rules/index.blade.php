@extends('layouts.app')

@section('title','Atur Peraturan')
@section('subtitle','Kelola jenis pelanggaran dan poin')

@section('content')
<div class="max-w-4xl mx-auto">

  <style>
    .card-bg.force-theme, .card-bg.force-theme .force-bg { background-color:#fff !important; color:#111827 !important; }
    .card-bg.force-theme .force-border { border-color: #e5e7eb !important; }
    .dark .card-bg.force-theme, .dark .card-bg.force-theme .force-bg { background-color:#374151 !important; color:#e5e7eb !important; }
  </style>

  <div class="card-bg force-theme p-6 rounded-lg shadow-sm bg-white dark:bg-gray-700">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h2 class="text-lg font-semibold">Atur Peraturan</h2>
        <p class="text-sm text-gray-500">Tambah, edit, atau hapus jenis pelanggaran.</p>
      </div>
      <a href="{{ route('rules.create') }}" class="px-4 py-2 bg-indigo-600 text-white rounded">Tambah Rule</a>
    </div>

    @if(session('success'))
      <div class="alert alert-success mb-3">{{ session('success') }}</div>
    @endif

    <div class="overflow-x-auto">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="force-bg force-border">
          <tr>
            <th class="px-4 py-3 text-left">#</th>
            <th class="px-4 py-3 text-left">Nama</th>
            <th class="px-4 py-3 text-left">Points</th>
            <th class="px-4 py-3 text-left">Deskripsi</th>
            <th class="px-4 py-3 text-center">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          @forelse($rules as $i => $r)
            <tr>
              <td class="px-4 py-3">{{ $rules->firstItem() + $i }}</td>
              <td class="px-4 py-3 font-medium">{{ $r->name }}</td>
              <td class="px-4 py-3 font-mono">{{ $r->points }}</td>
              <td class="px-4 py-3">{{ \Illuminate\Support\Str::limit($r->description, 120) }}</td>
              <td class="px-4 py-3 text-center">
                <a href="{{ route('rules.edit', $r->id) }}" class="px-2 py-1 border rounded mr-1">Edit</a>

                <form action="{{ route('rules.destroy', $r->id) }}" method="POST" style="display:inline" onsubmit="return confirm('Hapus rule ini?')">
                  @csrf @method('DELETE')
                  <button type="submit" class="px-2 py-1 border rounded text-red-600">Hapus</button>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="px-4 py-6 text-center text-sm text-gray-500">Belum ada rule.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="mt-4">
      {{ $rules->links() }}
    </div>
  </div>
</div>
@endsection
