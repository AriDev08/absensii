{{-- resources/views/partials/notifications.blade.php --}}
@if(session('success'))
    <div class="px-4 py-3 rounded-md bg-green-50 border border-green-100 text-green-800">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="px-4 py-3 rounded-md bg-rose-50 border border-rose-100 text-rose-800">
        {{ session('error') }}
    </div>
@endif

@if ($errors->any())
    <div class="px-4 py-3 rounded-md bg-amber-50 border border-amber-100 text-amber-800">
        <ul class="list-disc list-inside">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif
