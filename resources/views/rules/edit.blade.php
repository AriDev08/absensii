@extends('layouts.app')

@section('title','Edit Rule')
@section('subtitle','Ubah jenis pelanggaran')

@section('content')
<div class="max-w-2xl mx-auto">
  <div class="card-bg force-theme p-6 rounded shadow-sm">
    <h3 class="font-semibold mb-4">Edit Rule</h3>

    @if($errors->any())
      <div class="mb-3 text-red-600">
        <ul>
          @foreach($errors->all() as $err) <li>{{ $err }}</li> @endforeach
        </ul>
      </div>
    @endif

    <form action="{{ route('rules.update', $rule->id) }}" method="POST" class="space-y-3">
      @csrf @method('PUT')
      <div>
        <label class="block text-sm">Nama</label>
        <input type="text" name="name" value="{{ old('name', $rule->name) }}" class="mt-1 block w-full rounded p-2 force-border force-bg" required>
      </div>

      <div>
        <label class="block text-sm">Points</label>
        <input type="number" name="points" value="{{ old('points', $rule->points) }}" min="0" class="mt-1 block w-full rounded p-2 force-border force-bg" required>
      </div>

      <div>
        <label class="block text-sm">Deskripsi</label>
        <textarea name="description" rows="3" class="mt-1 block w-full rounded p-2 force-border force-bg">{{ old('description', $rule->description) }}</textarea>
      </div>

      <div class="flex justify-end gap-2">
        <a href="{{ route('rules.index') }}" class="px-3 py-2 border rounded">Batal</a>
        <button class="px-3 py-2 bg-indigo-600 text-white rounded">Simpan</button>
      </div>
    </form>
  </div>
</div>
@endsection
    