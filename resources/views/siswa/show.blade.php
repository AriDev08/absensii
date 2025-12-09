{{-- resources/views/siswa/show.blade.php --}}
@extends('layouts.app')

@section('title', 'Detail Siswa')
@section('subtitle', 'Informasi lengkap siswa')

@section('content')
<div class="max-w-4xl mx-auto">
  @if(session('success'))
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        Swal.fire({ icon: 'success', title: 'Berhasil!', text: '{{ session("success") }}', timer: 1600, showConfirmButton: false });
      });
    </script>
  @endif

  <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    {{-- Left: nokartu card --}}
    <div class="md:col-span-1">
      <div id="card-nokartu" class="bg-white rounded-lg shadow p-6 flex flex-col items-center justify-center space-y-4">
        <div class="text-sm text-gray-500">NO KARTU (RFID)</div>
        <div id="nokartu-badge" class="text-2xl md:text-3xl font-mono font-semibold text-indigo-700 bg-indigo-50 px-6 py-3 rounded-lg">
          {{-- initial value diisi oleh JS --}}
          —
        </div>
        <div class="text-xs text-gray-400">Tempel kartu pada reader untuk memperbarui tampilan</div>
        <div id="nokartu-hint" class="text-sm text-gray-600 hidden">Kartu terbaca saat ini.</div>
      </div>

      <div class="mt-4 space-y-2">
        <a href="{{ route('siswa.index') }}" class="block text-sm bg-white border rounded-lg p-3 hover:bg-gray-50">Daftar Siswa</a>
        <a href="{{ route('siswa.edit', $siswa->id) }}" class="block text-sm bg-white border rounded-lg p-3 hover:bg-gray-50">Edit Siswa</a>
      </div>
    </div>

    {{-- Right: details --}}
    <div class="md:col-span-2">
      <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold mb-4">Detail {{ $siswa->nama }}</h3>

        <div class="grid grid-cols-1 gap-3">
          <div class="flex justify-between border-b pb-2">
            <div class="text-sm text-gray-500">NIS</div>
            <div class="text-sm font-medium">{{ $siswa->nis }}</div>
          </div>

          <div class="flex justify-between border-b pb-2">
            <div class="text-sm text-gray-500">Absen</div>
            <div class="text-sm font-medium">{{ $siswa->absen }}</div>
          </div>

          <div class="flex justify-between border-b pb-2">
            <div class="text-sm text-gray-500">Nama</div>
            <div class="text-sm font-medium">{{ $siswa->nama }}</div>
          </div>

          <div class="flex justify-between border-b pb-2">
            <div class="text-sm text-gray-500">Kelas</div>
            <div class="text-sm font-medium">{{ optional($siswa->kelas)->nama_kelas ?? '-' }}</div>
          </div>

          <div class="flex justify-between border-b pb-2">
            <div class="text-sm text-gray-500">Jurusan</div>
            <div class="text-sm font-medium">{{ optional($siswa->jurusan)->nama_jurusan ?? '-' }}</div>
          </div>

          <div class="flex justify-between border-b pb-2">
            <div class="text-sm text-gray-500">No Kartu (nokartu)</div>
            <div id="nokartu-current" class="text-sm font-mono">{{ $siswa->nokartu ?? '-' }}</div>
          </div>

          <div class="flex justify-between pt-3">
            <div class="text-sm text-gray-400">Dibuat</div>
            <div class="text-sm text-gray-600">{{ $siswa->created_at ? $siswa->created_at->format('d M Y H:i') : '-' }}</div>
          </div>

          <div class="flex justify-between">
            <div class="text-sm text-gray-400">Terakhir diperbarui</div>
            <div class="text-sm text-gray-600">{{ $siswa->updated_at ? $siswa->updated_at->diffForHumans() : '-' }}</div>
          </div>
        </div>

        <div class="mt-6 flex items-center gap-3">
          <a href="{{ route('siswa.edit', $siswa->id) }}" class="px-4 py-2 bg-indigo-600 text-white rounded shadow">Edit</a>

          {{-- delete form --}}
          <form action="{{ route('siswa.destroy', $siswa->id) }}" method="POST" class="inline-block" id="delete-form">
            @csrf
            @method('DELETE')
            <button type="button" id="btn-delete" class="px-4 py-2 border rounded text-sm text-red-600">Hapus</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  // tampilkan initial nokartu dari server (jika ada)
  const initialNok = {!! json_encode($siswa->nokartu ?? '') !!};

  const nokBadge = document.getElementById('nokartu-badge');
  const nokCurrent = document.getElementById('nokartu-current');
  const hint = document.getElementById('nokartu-hint');

  function setBadge(nok) {
    nokBadge.textContent = nok || '—';
    nokCurrent.textContent = nok || (initialNok || '-');
    if (nok) hint.classList.remove('hidden'); else hint.classList.add('hidden');
  }

  // set initial
  setBadge(initialNok);

  // polling untuk menampilkan kartu yang sedang terbaca (opsional)
  async function updateRfid() {
    try {
      const res = await fetch("{{ route('rfid.current') }}");
      if (!res.ok) return;
      const data = await res.json();
      const nok = data.nokartu ?? '';
      setBadge(nok);
    } catch (err) {
      console.error('Gagal mengambil rfid', err);
    }
  }

  setInterval(updateRfid, 1000);
  updateRfid();

  // konfirmasi hapus
  document.getElementById('btn-delete').addEventListener('click', function(){
    Swal.fire({
      title: 'Yakin menghapus?',
      text: 'Data siswa akan dihapus secara permanen.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Ya, hapus',
      cancelButtonText: 'Batal'
    }).then(result => {
      if (result.isConfirmed) {
        document.getElementById('delete-form').submit();
      }
    });
  });
</script>
@endsection
