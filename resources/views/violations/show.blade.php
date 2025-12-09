@extends('layouts.app')

@section('content')
<div class="container p-4">
  <h3>Pelanggaran #{{ $violation->id }}</h3>
  <div class="card p-4">
    <p><strong>Siswa:</strong> <a href="{{ route('siswa.show', $violation->siswa->id) }}">{{ $violation->siswa->nama }} ({{ $violation->siswa->nis }})</a></p>
    <p><strong>Pelanggaran:</strong> {{ $violation->rule->name ?? '—' }} ({{ $violation->points }} poin)</p>
    <p><strong>Catatan:</strong> {{ $violation->notes ?? '-' }}</p>
    <p><strong>Kejadian:</strong> {{ $violation->occurred_at?->format('Y-m-d H:i') ?? $violation->created_at->format('Y-m-d H:i') }}</p>
    <p><strong>Pelapor:</strong> {{ $violation->reported_name ?? ($violation->reported_by ? 'User '.$violation->reported_by : '-') }}</p>
    <a href="{{ route('violations.index') }}" class="btn btn-secondary mt-2">Kembali</a>
  </div>
</div>
@endsection
