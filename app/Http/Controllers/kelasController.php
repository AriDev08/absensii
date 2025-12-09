<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\Absensi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Jurusan;
class KelasController extends Controller
{
    // List kelas (web view)
    public function index()
    {
        $kelas = Kelas::orderBy('nama_kelas')->paginate(12);
        return view('kelas.index', compact('kelas'));
    }

    // Tampilkan form create (web)


    public function create()
    {
        $jurusan = Jurusan::orderBy('nama_jurusan')->get();
        return view('kelas.create', compact('jurusan'));
    }
    
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_kelas' => 'required|string|max:191',
            'angkatan'   => 'nullable|string|max:50',
            'singkatan'  => 'nullable|string|max:50',
            'jurusan_id' => 'nullable|integer|exists:jurusan,id',
        ]);
    
        Kelas::create($data);
        return redirect()->route('kelas.index')->with('success','Kelas berhasil ditambahkan.');
    }
    
    // Show — route model binding param name is $kela, map ke $kelas supaya view konsisten (web)
    public function show(Kelas $kela)
    {
        $kelas = $kela;
        // memuat relasi count siswa optional
        $kelas->loadCount('siswa');
        return view('kelas.show', compact('kelas'));
    }

    // Edit — kirim $kelas ke view (web)
    public function edit(Kelas $kela)
    {
        $kelas = $kela;
        return view('kelas.edit', compact('kelas'));
    }

    // Update kelas (web)
    public function update(Request $request, Kelas $kela)
    {
        $data = $request->validate([
            'nama_kelas' => 'required|string|max:191',
            'angkatan'   => 'nullable|string|max:50',
            'singkatan'  => 'nullable|string|max:50',
        ]);

        $kela->update($data);

        return redirect()->route('kelas.index')->with('success', 'Kelas berhasil diperbarui.');
    }

    // Hapus kelas (web)
    public function destroy(Kelas $kela)
    {
        // Hati-hati: ini juga akan menghapus kelas meskipun ada siswa.
        // Jika ingin mencegah penghapusan saat masih ada siswa, tambahkan cek.
        $siswaCount = Siswa::where('kelas_id', $kela->id)->count();
        if ($siswaCount > 0) {
            // Jika Anda ingin tetap menghapus siswa saat menghapus kelas, ganti logika ini
            // dengan Siswa::where('kelas_id', $kela->id)->delete();
            return redirect()->back()->with('error', "Tidak bisa menghapus kelas yang masih memiliki {$siswaCount} siswa.");
        }

        $kela->delete();
        return redirect()->route('kelas.index')->with('success', 'Kelas berhasil dihapus.');
    }

    /**
     * Naik Kelas
     * - Jika request->kelas_id diberikan: proses hanya kelas tersebut
     * - Jika kosong: proses semua kelas
     *
     * Default behavior:
     *  - X  -> XI
     *  - XI -> XII
     *  - XII -> hapus siswa di kelas tersebut lalu hapus record kelas (anggap lulus)
     */
    public function naikKelas(Request $request)
    {
        $kelasId = $request->input('kelas_id'); // nullable

        DB::beginTransaction();
        try {
            $movedCount = 0;
            $deletedCount = 0;
            $skipped = [];

            $kelasList = $kelasId ? Kelas::where('id', $kelasId)->get() : Kelas::all();

            foreach ($kelasList as $kelas) {
                $name = trim($kelas->nama_kelas);

                // XII -> hapus siswa dan hapus kelas
                if (preg_match('/^\s*(XII)\b/i', $name)) {
                    $cnt = Siswa::where('kelas_id', $kelas->id)->count();
                    if ($cnt > 0) {
                        Siswa::where('kelas_id', $kelas->id)->delete();
                        $deletedCount += $cnt;
                    }
                    $kelas->delete();
                    continue;
                }

                // XI -> jadi XII
                if (preg_match('/^\s*(XI)\b/i', $name)) {
                    $newName = preg_replace('/^\s*XI\b/i', 'XII', $name, 1);
                    $target = Kelas::whereRaw('LOWER(nama_kelas) = ?', [mb_strtolower($newName)])->first();
                    if ($target) {
                        $cnt = Siswa::where('kelas_id', $kelas->id)->update(['kelas_id' => $target->id]);
                        $movedCount += $cnt;
                    } else {
                        $skipped[] = "Target '{$newName}' tidak ditemukan untuk '{$name}'";
                    }
                    continue;
                }

                // X -> jadi XI
                if (preg_match('/^\s*(X)\b/i', $name)) {
                    $newName = preg_replace('/^\s*X\b/i', 'XI', $name, 1);
                    $target = Kelas::whereRaw('LOWER(nama_kelas) = ?', [mb_strtolower($newName)])->first();
                    if ($target) {
                        $cnt = Siswa::where('kelas_id', $kelas->id)->update(['kelas_id' => $target->id]);
                        $movedCount += $cnt;
                    } else {
                        $skipped[] = "Target '{$newName}' tidak ditemukan untuk '{$name}'";
                    }
                    continue;
                }

                // bukan pola X/XI/XII
                $skipped[] = "Lewatkan '{$name}' (bukan X/XI/XII)";
            }

            DB::commit();

            $msg = "Naik kelas selesai. Dipindahkan: {$movedCount} siswa.";
            if ($deletedCount) $msg .= " Dihapus (lulus) dari kelas XII: {$deletedCount} siswa.";
            if (count($skipped)) $msg .= " Catatan: " . implode('; ', $skipped);

            return redirect()->back()->with('success', $msg);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Gagal naik kelas: '.$e->getMessage());
            return redirect()->back()->with('error', 'Proses naik kelas gagal: '.$e->getMessage());
        }
    }

    /**
     * API: daftar kelas JSON
     * GET /api/kelas
     * Response: { ok: true, data: [ {id, nama_kelas, singkatan, angkatan} ] }
     */
    public function apiIndex(Request $request)
    {
        try {
            $kelas = Kelas::select('id', 'nama_kelas', 'singkatan', 'angkatan')
                ->orderBy('nama_kelas')
                ->get();

            return response()->json(['ok' => true, 'data' => $kelas], 200);
        } catch (\Throwable $e) {
            Log::error('apiIndex kelas error: '.$e->getMessage());
            return response()->json(['ok' => false, 'message' => 'Gagal ambil daftar kelas'], 500);
        }
    }

    /**
     * API: daftar siswa di sebuah kelas beserta status absensi untuk tanggal tertentu
     * GET /api/kelas/students?kelas_id=1&tanggal=2025-09-28
     * - Mengembalikan semua siswa di kelas (bahkan yang belum absen)
     * - field tambahan: status (null jika belum absen), jam (waktu absen)
     */
    public function studentsWithAttendance(Request $request)
    {
        $validated = $request->validate([
            'kelas_id' => 'required|integer|exists:kelas,id',
            'tanggal'  => 'nullable|date',
        ]);
    
        $kelasId = (int)$validated['kelas_id'];
        $tanggal = $validated['tanggal'] ?? Carbon::now('Asia/Jakarta')->toDateString();
    
        try {
            // Ambil siswa (termasuk kolom 'absen') dan load absensi khusus tanggal yang diminta
            $siswas = Siswa::where('kelas_id', $kelasId)
                ->select('id', 'nama', 'nis', 'kelas_id', 'absen')
                ->with(['absensi' => function($q) use ($tanggal) {
                    $q->where('tanggal', $tanggal)
                      ->select('id','siswa_id','status','jam','tipe_id','tanggal');
                }])
                // Urutkan: yang punya absen (angka) dulu, berdasarkan nilai numerik absen, lalu nama
                ->orderByRaw("CASE WHEN absen IS NULL OR TRIM(absen) = '' THEN 1 ELSE 0 END ASC")
                ->orderByRaw("CAST(REPLACE(absen, '-', '') AS UNSIGNED) ASC")
                ->orderBy('nama')
                ->get();
    
            // Map untuk output yang konsisten
            $data = $siswas->map(function($s) {
                // relasi absensi: mungkin kosong (belum absen)
                $a = ($s->absensi && $s->absensi->count()) ? $s->absensi->first() : null;
    
                return [
                    'id' => $s->id,
                    'nama' => $s->nama,
                    'nis' => $s->nis,
                    'kelas_id' => $s->kelas_id,
                    'absen' => $s->absen, // bisa '06' atau null
                    'status' => $a->status ?? null,
                    'jam' => $a->jam ?? null,
                    'tipe_id' => $a->tipe_id ?? null,
                    'absensi_id' => $a->id ?? null,
                ];
            })->values();
    
            return response()->json([
                'ok' => true,
                'kelas_id' => $kelasId,
                'tanggal' => $tanggal,
                'count' => $data->count(),
                'data' => $data,
            ], 200);
    
        } catch (\Throwable $e) {
            Log::error('studentsWithAttendance error: '.$e->getMessage());
            if (config('app.debug')) {
                return response()->json(['ok' => false, 'message' => 'Gagal ambil data siswa/absensi', 'error' => $e->getMessage()], 500);
            }
            return response()->json(['ok' => false, 'message' => 'Gagal ambil data siswa/absensi'], 500);
        }
    }
    public function studentsForKelas(Request $request, $kelasIdPath = null)
{
    // terima baik dari path param atau query param
    $kelasId = $kelasIdPath ?? $request->input('kelas_id');

    if (empty($kelasId)) {
        return response()->json(['ok' => false, 'message' => 'kelas_id diperlukan'], 422);
    }

    try {
        $siswas = Siswa::where('kelas_id', $kelasId)
            ->orderBy('absen') // optional; atau orderBy('nama')
            ->orderBy('nama')
            ->get(['id','nama','nis','kelas_id']);

        return response()->json(['ok' => true, 'count' => $siswas->count(), 'data' => $siswas], 200);
    } catch (\Throwable $e) {
        Log::error('studentsForKelas error: '.$e->getMessage());
        return response()->json(['ok' => false, 'message' => 'Gagal ambil siswa: '.$e->getMessage()], 500);
    }
}
}
