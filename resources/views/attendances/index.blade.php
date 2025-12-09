@extends('layouts.app')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>Daftar Attendances</h4>
        <a href="{{ route('attendances.create') }}" class="btn btn-primary">Tambah Attendance</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <table class="table table-striped">
        <thead>
            <tr>
                <th>User</th>
                <th>Date</th>
                <th>Check-in</th>
                <th>Check-out</th>
                <th>Status</th>
                <th>Location</th>
            </tr>
        </thead>
        <tbody>
            @forelse($attendances as $a)
                <tr>
                    <td>{{ $a->user->name ?? '—' }}</td>
                    <td>{{ $a->date->format('Y-m-d') }}</td>
                    <td>{{ $a->check_in_time ? $a->check_in_time->format('H:i') : '-' }}
                        <div class="small text-muted">{{ $a->check_in_lat ? ($a->check_in_lat . ', ' . $a->check_in_lng) : '' }}</div>
                    </td>
                    <td>{{ $a->check_out_time ? $a->check_out_time->format('H:i') : '-' }}
                        <div class="small text-muted">{{ $a->check_out_lat ? ($a->check_out_lat . ', ' . $a->check_out_lng) : '' }}</div>
                    </td>
                    <td>{{ $a->status }}</td>
                    <td>{{ $a->location_name }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Tidak ada data</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $attendances->links() }}
</div>
@endsection
