<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Violation;
use App\Models\Rule;
use App\Models\Siswa;
use App\Models\Kelas;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ViolationsController extends Controller
{
    /**
     * Index: list pelanggaran dengan filter/pagination
     * - mendukung filter: q, rule_id, siswa_id, kelas_id, from, to
     */
    public function index(Request $request)
    {
        $q = $request->input('q');
        $ruleId = $request->input('rule_id');
        $siswaId = $request->input('siswa_id');
        $kelasId = $request->input('kelas_id');
        $from = $request->input('from');
        $to = $request->input('to');

        // eager load siswa->kelas and rule
        $query = Violation::with(['siswa.kelas', 'rule'])->orderBy('created_at','desc');

        if ($q) {
            $query->where(function($sub) use ($q) {
                $sub->where('notes', 'like', "%{$q}%")
                    ->orWhereHas('siswa', function($sq) use ($q) {
                        $sq->where('nama', 'like', "%{$q}%")
                           ->orWhere('nis', 'like', "%{$q}%");
                    });
            });
        }

        if ($ruleId) {
            $query->where('rule_id', $ruleId);
        }

        if ($siswaId) {
            $query->where('siswa_id', $siswaId);
        }

        // filter by kelas: pelanggaran yang dimiliki siswa dari kelas tertentu
        if ($kelasId) {
            $query->whereHas('siswa', function($sq) use ($kelasId) {
                $sq->where('kelas_id', $kelasId);
            });
        }

        if ($from) {
            $query->whereDate('occurred_at', '>=', $from);
        }

        if ($to) {
            $query->whereDate('occurred_at', '<=', $to);
        }

        $violations = $query->paginate(20)->appends($request->query());

        $rules = Rule::orderBy('name')->get();
        $kelas = Kelas::orderBy('nama_kelas')->get();

        return view('violations.index', compact('violations','rules','kelas'));
    }

    /**
     * Show create form; menerima optional siswaId untuk preselect.
     *
     * IMPORTANT: Request $request harus diletakkan sebelum $siswaId agar Laravel
     * dependency injection dan route parameter tidak saling bertabrakan.
     *
     * Behavior:
     * - jika $siswaId diberikan: load selected siswa dan siswa lain dalam kelas yang sama
     * - jika request->kelas_id ada: load siswa dari kelas tersebut
     * - jika tidak ada: kirim students kosong (frontend akan panggil AJAX saat user pilih kelas)
     */
    public function create(Request $request, $siswaId = null)
    {
        $kelas = Kelas::orderBy('nama_kelas')->get();
        $rules = Rule::orderBy('name')->get();

        $students = collect(); // default kosong (frontend akan memuat via AJAX saat kelas dipilih)
        $selectedSiswa = null;

        // jika ada siswaId di route, load selected siswa dan isikan students dari kelasnya
        if ($siswaId) {
            $selectedSiswa = Siswa::with('kelas')->find($siswaId);
            if ($selectedSiswa) {
                $students = Siswa::where('kelas_id', $selectedSiswa->kelas_id)
                                  ->orderBy('nama')
                                  ->get(['id','nama','nis']);
            }
        }

        // jika ada kelas_id di query string, load siswa dari kelas tersebut
        $kelasId = $request->input('kelas_id');
        if (!$selectedSiswa && $kelasId) {
            $students = Siswa::where('kelas_id', $kelasId)
                              ->orderBy('nama')
                              ->get(['id','nama','nis']);
        }

        return view('violations.create', compact('kelas','rules','students','selectedSiswa'));
    }

    /**
     * Store violation. Mengembalikan JSON untuk AJAX, atau redirect untuk form biasa.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'siswa_id' => 'required|exists:siswas,id',
            'rule_id' => 'required|exists:rules,id',
            'notes' => 'nullable|string',
            'occurred_at' => 'nullable|date',
        ]);

        try {
            $rule = Rule::findOrFail($validated['rule_id']);

            $v = Violation::create([
                'siswa_id' => $validated['siswa_id'],
                'rule_id' => $rule->id,
                'points' => $rule->points,
                'reported_by' => Auth::id(),
                'reported_name' => Auth::user()?->name ?? null,
                'notes' => $validated['notes'] ?? null,
                'occurred_at' => $validated['occurred_at'] ?? Carbon::now()
            ]);

            if ($request->wantsJson() || $request->ajax() || $request->header('Accept') === 'application/json') {
                return response()->json(['success' => true, 'violation' => $v], 201);
            }

            return redirect()->route('violations.index')->with('success', 'Pelanggaran berhasil dicatat.');
        } catch (\Throwable $e) {
            Log::error('Violations store error: '.$e->getMessage());
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Terjadi kesalahan saat menyimpan: '.$e->getMessage()], 500);
            }
            return redirect()->back()->withErrors(['error' => 'Terjadi kesalahan: '.$e->getMessage()])->withInput();
        }
    }

    /**
     * Show single violation
     */
    public function show(Violation $violation)
    {
        $violation->load('siswa.kelas','rule');
        return view('violations.show', compact('violation'));
    }

    /**
     * Destroy violation
     */
    public function destroy(Violation $violation)
    {
        try {
            $violation->delete();
            return redirect()->route('violations.index')->with('success', 'Pelanggaran dihapus.');
        } catch (\Throwable $e) {
            Log::error('Violations destroy error: '.$e->getMessage());
            return redirect()->back()->with('error', 'Gagal menghapus: '.$e->getMessage());
        }
    }
}
