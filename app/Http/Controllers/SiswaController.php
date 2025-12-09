<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Jurusan;
use App\Models\Rfid;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;

class SiswaController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->input('q');

        $siswa = Siswa::with(['kelas','jurusan'])
            ->when($q, function($query, $q) {
                $query->where('nis', 'like', "%{$q}%")
                      ->orWhere('nama', 'like', "%{$q}%")
                      ->orWhereHas('kelas', function($q2) use ($q) {
                          $q2->where('nama_kelas', 'like', "%{$q}%");
                      });
            })
            ->orderBy('nama')
            ->paginate(15);

        return view('siswa.index', compact('siswa'));
    }

    public function create()
    {
        $kelas = Kelas::all();
        $jurusan = Jurusan::all();
        $rfid = Rfid::first();
        $nokartu = $rfid ? $rfid->nokartu : null;

        return view('siswa.create', compact('kelas','jurusan','nokartu'));
    }

    public function edit(Siswa $siswa)
    {
        $kelas = Kelas::orderBy('nama_kelas')->get();
        $jurusan = Jurusan::orderBy('nama_jurusan')->get();

        return view('siswa.edit', compact('siswa', 'kelas', 'jurusan'));
    }

    public function update(Request $request, Siswa $siswa)
    {
        $validated = $request->validate([
            'nis' => ['required', Rule::unique((new Siswa())->getTable(), 'nis')->ignore($siswa->id)],
            'absen' => ['required'],
            'nama' => ['required', 'string', 'max:255'],
            'kelas_id' => ['required', 'exists:'.(new Kelas())->getTable().',id'],
            'jurusan_id' => ['required', 'exists:'.(new Jurusan())->getTable().',id'],
            'nokartu' => ['nullable', 'string'],
        ]);

        $siswa->update($validated);

        return redirect()->route('siswa.index')->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function show(Siswa $siswa)
    {
        $siswa->load(['kelas','jurusan']);
        return view('siswa.show', compact('siswa'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nis' => 'required|string|unique:siswas,nis',
            'nama' => 'required|string',
            'kelas_id' => 'required|exists:kelas,id',
            'absen' => 'required|string',
            'jurusan_id' => 'required|exists:jurusan,id',
            'nokartu' => 'required|string|unique:siswas,nokartu',
        ]);
    
        DB::beginTransaction();
        try {
            // buat siswa
            $siswa = Siswa::create($validated);
    
            // username = nis, password = nokartu (hash saat simpan)
            $username = $siswa->nis;
            $rawPassword = $siswa->nokartu; // simpan hash, tapi password asli = nokartu
    
            // cari user yang sudah ada dengan username = nis
            $user = User::where('username', $username)->first();
    
            if ($user) {
                // update user yang sudah ada agar terhubung dengan siswa ini
                $user->name = $siswa->nama;
                $user->siswa_id = $siswa->id;
                $user->role = 'siswa';
                $user->no_wa = $user->no_wa ?? '';
                // update password ke nokartu (hash)
                $user->password = Hash::make($rawPassword);
                $user->save();
            } else {
                // buat user baru dengan username = nis
                User::create([
                    'name' => $siswa->nama,
                    'username' => $username,
                    'email' => null,
                    'no_wa' => '',
                    'password' => Hash::make($rawPassword),
                    'role' => 'siswa',
                    'siswa_id' => $siswa->id,
                ]);
            }
    
            // Kosongkan reader RFID
            Rfid::query()->update(['nokartu' => null]);
    
            DB::commit();
    
            return redirect()->back()->with('success', "Data siswa berhasil disimpan. Akun dibuat/diperbarui dengan username={$username} (password = nomor kartu).");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Siswa store error: '.$e->getMessage());
            return redirect()->back()->withErrors(['error' => 'Terjadi kesalahan: ' . $e->getMessage()])->withInput();
        }
    }
    // endpoint polling — gunakan nama ini (lihat routes)
    public function currentRfid()
    {
        $rfid = Rfid::first();
        return response()->json(['nokartu' => $rfid ? $rfid->nokartu : null]);
    }

    // helper untuk username unik
    protected function makeUniqueUsername($name)
    {
        $base = Str::of($name)->lower()->trim()->replaceMatches('/\s+/', '.')->__toString();
        $username = $base;
        $i = 1;
        while (User::where('username', $username)->exists()) {
            $username = $base . '.' . $i++;
        }
        return $username;
    }


    public function bulkPromote(Request $request)
    {
        $ids = $request->input('selected') ?? $request->selected ?? [];
        if (empty($ids) || !is_array($ids)) {
            $message = 'Tidak ada siswa terpilih.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['error' => $message], 422);
            }
            return back()->with('error', $message);
        }
    
        $levels = ['X', 'XI', 'XII'];
    
        DB::beginTransaction();
        try {
            $siswas = Siswa::with('kelas', 'user')->whereIn('id', $ids)->get();
    
            foreach ($siswas as $siswa) {
                $kelas = $siswa->kelas;
    
                // jika siswa tidak punya kelas atau angkatan tidak terdefinisi -> skip + log
                if (!$kelas || empty($kelas->angkatan)) {
                    Log::warning("Promote: siswa {$siswa->id} tidak punya kelas/angkatan - dilewati.");
                    continue;
                }
    
                $current = strtoupper(trim($kelas->angkatan));
    
                // cari posisi current di levels
                $idx = array_search($current, $levels, true);
                if ($idx === false) {
                    Log::warning("Promote: angkatan tidak valid untuk siswa {$siswa->id}: '{$kelas->angkatan}' - dilewati.");
                    continue;
                }
    
                // jika sudah di level terakhir -> lulus -> hapus siswa & user
                if ($idx === count($levels) - 1) {
                    if ($siswa->user) {
                        try { $siswa->user->delete(); } catch (\Exception $e) {
                            Log::error("Promote: gagal hapus user untuk siswa {$siswa->id}: ".$e->getMessage());
                        }
                    }
                    $siswa->delete();
                    Log::info("Promote: siswa {$siswa->id} dihapus (lulus, angkatan {$current}).");
                    continue;
                }
    
                // tentukan next level
                $next = $levels[$idx + 1];
    
                // cari kelas target: prioritas singkatan jika ada
                $chosen = null;
                if (!empty($kelas->singkatan)) {
                    $chosen = Kelas::where('angkatan', $next)
                                   ->whereRaw('COALESCE(singkatan, "") = ?', [trim($kelas->singkatan)])
                                   ->first();
                }
    
                // fallback: ambil kelas pertama dengan angkatan target
                if (!$chosen) {
                    $chosen = Kelas::where('angkatan', $next)->first();
                }
    
                // jika masih tidak ada -> buat kelas baru sederhana
                if (!$chosen) {
                    $newName = $next . ($kelas->singkatan ? ' ' . $kelas->singkatan : '');
                    $chosen = Kelas::create([
                        'nama_kelas' => $newName,
                        'angkatan' => $next,
                        'singkatan' => $kelas->singkatan ?? null,
                    ]);
                    Log::info("Promote: membuat kelas baru '{$chosen->nama_kelas}' (id {$chosen->id}) untuk siswa {$siswa->id}");
                }
    
                // pindahkan siswa ke kelas target
                $siswa->kelas_id = $chosen->id;
                $siswa->save();
    
                Log::info("Promote: siswa {$siswa->id} dipindah dari '{$kelas->nama_kelas}' (angkatan {$current}) ke '{$chosen->nama_kelas}' (angkatan {$next}).");
            }
    
            DB::commit();
    
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => 'Promosi selesai.']);
            }
            return back()->with('success', 'Promosi selesai.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('bulkPromote error: '.$e->getMessage());
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['error' => 'Terjadi kesalahan saat promosi: '.$e->getMessage()], 500);
            }
            return back()->with('error', 'Terjadi kesalahan saat promosi: '.$e->getMessage());
        }
    }
    
    public function bulkDelete(Request $request)
    {
        $ids = $request->input('selected', []);
        if (empty($ids) || !is_array($ids)) {
            $message = 'Tidak ada siswa terpilih.';
            if ($request->wantsJson() || $request->isJson() || $request->ajax()) {
                return response()->json(['error' => $message], 422);
            }
            return back()->with('error', $message);
        }

        DB::beginTransaction();
        try {
            $siswaList = Siswa::with('user')->whereIn('id', $ids)->get();
            $count = 0;
            foreach ($siswaList as $s) {
                if ($s->user) $s->user->delete();
                $s->delete();
                $count++;
            }
            DB::commit();

            $message = "Siswa terpilih berhasil dihapus ({$count}).";
            if ($request->wantsJson() || $request->isJson() || $request->ajax()) {
                return response()->json(['message' => $message, 'deleted' => $count]);
            }
            return back()->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('bulkDelete error: '.$e->getMessage());
            if ($request->wantsJson() || $request->isJson() || $request->ajax()) {
                return response()->json(['error' => 'Terjadi kesalahan saat menghapus: '.$e->getMessage()], 500);
            }
            return back()->with('error', 'Terjadi kesalahan saat menghapus: '.$e->getMessage());
        }
    }


    public function destroy(Siswa $siswa)
    {
        DB::beginTransaction();
        try {
            if ($siswa->user) $siswa->user->delete();
            $siswa->delete();

            DB::commit();
            return redirect()->route('siswa.index')->with('success', 'Siswa berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('destroy siswa error: '.$e->getMessage());
            return redirect()->route('siswa.index')->with('error', 'Terjadi kesalahan saat menghapus siswa: '.$e->getMessage());
        }
    }

    /**
     * Detect class level (10, 11, 12) from a class name string.
     * Returns 10|11|12|null
     */
    protected function getClassLevel(string $namaKelas)
    {
        $n = strtoupper($namaKelas);

        // Prioritas: Roman numerals
        if (preg_match('/\bXII\b/i', $n)) return 12;
        if (preg_match('/\bXI\b/i', $n)) return 11;
        // X but not XI/XII
        if (preg_match('/\bX\b/i', $n) && !preg_match('/\bXI\b|\bXII\b/i', $n)) return 10;

        // Angka eksplisit
        if (preg_match('/\b12\b/', $n)) return 12;
        if (preg_match('/\b11\b/', $n)) return 11;
        if (preg_match('/\b10\b/', $n)) return 10;

        // Awalan angka (mis "10 RPL")
        if (preg_match('/^10\b/', $n)) return 10;
        if (preg_match('/^11\b/', $n)) return 11;
        if (preg_match('/^12\b/', $n)) return 12;

        return null;
    }
    
    
}
