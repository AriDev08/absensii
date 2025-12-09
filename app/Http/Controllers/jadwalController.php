<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\DB;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Http\Request;

class JadwalController extends Controller
{
    // GET /jadwal
    public function index(Request $request)
    {
        $kelasId = $request->query('kelas');

        $query = Jadwal::with('kelas','guru')
            ->when($kelasId, fn($q) => $q->where('kelas_id', $kelasId))
            ->orderBy('kelas_id')
            ->orderBy('periode')
            ->orderByRaw("FIELD(jenis, 'pelajaran','istirahat','pulang')");

        $jadwals = $query->paginate(25)->withQueryString();
        $kelasOptions = Kelas::orderBy('nama_kelas')->get();

        return view('jadwal.index', compact('jadwals','kelasOptions','kelasId'));
    }

    // GET /jadwal/create
    public function create()
    {
        $kelasOptions = Kelas::orderBy('nama_kelas')->get();
        $gurus = User::where('role', 'guru')->orderBy('name')->get();
        $hariOptions = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];

        return view('jadwal.create', compact('kelasOptions','gurus','hariOptions'));
    }

    // POST /jadwal  (menerima multiple entries)
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kelas_id' => 'required|exists:kelas,id',
            'hari' => 'required|string|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
            'entries' => 'required|array|min:1',
            'entries.*.periode' => 'nullable|integer|min:1',
            'entries.*.jenis' => 'required|in:pelajaran,istirahat,pulang',
            'entries.*.mata_pelajaran' => 'nullable|string|max:191',
            'entries.*.guru_id' => 'nullable|exists:users,id',
            'entries.*.jam_mulai' => 'nullable|date_format:H:i',
            'entries.*.jam_selesai' => 'nullable|date_format:H:i',
            'entries.*.keterangan' => 'nullable|string',
        ]);

        $kelasId = $validated['kelas_id'];
        $hari = $validated['hari'];

        DB::beginTransaction();
        try {
            // Opsional: jika ingin mengganti jadwal hari ini untuk kelas ini, uncomment baris berikut:
            // Jadwal::where('kelas_id', $kelasId)->where('hari', $hari)->delete();

            foreach ($validated['entries'] as $entry) {
                if (empty($entry['periode'])) {
                    // set periode otomatis ke max+1 per kelas+hari
                    $max = Jadwal::where('kelas_id', $kelasId)->where('hari', $hari)->max('periode') ?? 0;
                    $entry['periode'] = $max + 1;
                }

                Jadwal::create([
                    'kelas_id' => $kelasId,
                    'hari' => $hari,
                    'periode' => $entry['periode'] ?? null,
                    'jenis' => $entry['jenis'],
                    'mata_pelajaran' => $entry['mata_pelajaran'] ?? null,
                    'guru_id' => $entry['guru_id'] ?? null,
                    'jam_mulai' => $entry['jam_mulai'] ?? null,
                    'jam_selesai' => $entry['jam_selesai'] ?? null,
                    'keterangan' => $entry['keterangan'] ?? null,
                ]);
            }

            DB::commit();
            return redirect()->route('jadwal.index')->with('success', 'Jadwal berhasil disimpan.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->withErrors(['msg' => 'Gagal menyimpan jadwal: '.$e->getMessage()]);
        }
    }

    // GET /jadwal/{jadwal}
    public function show(Jadwal $jadwal)
    {
        $jadwal->load('kelas','guru');
        return view('jadwal.show', compact('jadwal'));
    }

    // GET /jadwal/{jadwal}/edit
    public function edit(Jadwal $jadwal)
    {
        $kelasOptions = Kelas::orderBy('nama_kelas')->get();
        $gurus = User::where('role', 'guru')->orderBy('name')->get();
        return view('jadwal.edit', compact('jadwal','kelasOptions','gurus'));
    }

    // PUT/PATCH /jadwal/{jadwal}
    public function update(Request $request, Jadwal $jadwal)
    {
        $data = $request->validate([
            'kelas_id' => 'required|exists:kelas,id',
            'hari' => 'required|string|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
            'periode' => 'nullable|integer|min:1',
            'jenis' => 'required|in:pelajaran,istirahat,pulang',
            'mata_pelajaran' => 'nullable|string|max:191',
            'guru_id' => 'nullable|exists:users,id',
            'jam_mulai' => 'nullable|date_format:H:i',
            'jam_selesai' => 'nullable|date_format:H:i',
            'keterangan' => 'nullable|string',
        ]);

        $jadwal->update($data);
        return redirect()->route('jadwal.index')->with('success', 'Jadwal berhasil diperbarui.');
    }

    // DELETE /jadwal/{jadwal}
    public function destroy(Jadwal $jadwal)
    {
        $jadwal->delete();
        return redirect()->route('jadwal.index')->with('success', 'Jadwal berhasil dihapus.');
    }
}
