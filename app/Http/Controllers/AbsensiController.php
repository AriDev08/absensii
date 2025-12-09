<?php

namespace App\Http\Controllers;

use App\Models\Rfid;
use App\Models\Siswa;
use App\Models\Tipe;
use App\Models\Jadwal;
use App\Models\Absensi;
use App\Models\Violation;
use App\Models\Rule;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class AbsensiController extends Controller
{
    // berapa menit sebelum jam selesai absen pulang boleh dilakukan
    protected $pulangAllowanceMinutes = 5;

    /**
     * Tampilkan halaman absen (Blade)
     */
    public function index()
    {
        $tipe = Tipe::first();
        $mode_absen = $tipe ? $tipe->mode : null;
        $mode = $mode_absen == 1 ? 'masuk' : ($mode_absen == 2 ? 'pulang' : 'tidak diketahui');

        $rfid = Rfid::first();
        $nokartu = $rfid ? $rfid->nokartu : null;

        // ambil 15 rekap absensi terakhir (untuk tampil di index)
        $recentAbsensi = Absensi::with('siswa')
            ->orderByDesc('created_at')
            ->limit(15)
            ->get();

        return view('absen.index', compact('mode','mode_absen','nokartu','recentAbsensi'));
    }

    /**
     * Route web scan (memakai CSRF)
     */
    public function scan(Request $request)
    {
        return $this->handleScan($request);
    }

    /**
     * API endpoint untuk hardware / AJAX: selalu kembalikan JSON
     */
    public function apiScan(Request $request)
    {
        if ($request->has('nokartu')) {
            $request->validate(['nokartu' => 'required|string']);
        }

        try {
            return $this->handleScan($request);
        } catch (\Throwable $e) {
            Log::error('apiScan outer error: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            $payload = ['ok' => false, 'message' => 'Server error saat memproses absen.'];
            if (config('app.debug')) {
                $payload['error'] = $e->getMessage();
                $payload['trace'] = collect(explode("\n", $e->getTraceAsString()))->slice(0, 8)->values();
            }
            return response()->json($payload, 500);
        }
    }

    /**
     * Core handler (dipakai oleh scan() dan apiScan())
     */
    protected function handleScan(Request $request)
    {
        DB::beginTransaction();
        $rfidModel = null;

        try {
            // ambil nokartu dari request atau tabel rfid
            $nokartu = $request->input('nokartu');
            $rfidModel = Rfid::first();
            if (!$nokartu && $rfidModel) {
                $nokartu = $rfidModel->nokartu;
            }

            if (!$nokartu) {
                return response()->json(['ok' => false, 'message' => 'Tidak ada kartu terdeteksi.'], 422);
            }

            // cari siswa
            $siswa = Siswa::where('nokartu', $nokartu)->first();
            if (!$siswa) {
                if ($rfidModel) {
                    $rfidModel->nokartu = null;
                    $rfidModel->save();
                }
                return response()->json(['ok' => false, 'message' => 'Kartu tidak dikenali.'], 404);
            }

            // tipe absen sekarang (1=masuk,2=pulang)
            $tipe = Tipe::first();
            $mode_absen = $tipe ? (int)$tipe->mode : 1;
            $modeLabel = $mode_absen === 1 ? 'masuk' : 'pulang';

            $now = Carbon::now('Asia/Jakarta');
            $tanggal = $now->toDateString();
            $jam = $now->toTimeString();

            // ambil kelas_id dari model siswa (lebih robust)
            $kelasId = $siswa->kelas_id ?? null;
            if (!$kelasId) {
                try {
                    if (method_exists($siswa, 'kelas')) {
                        $rel = $siswa->kelas()->first();
                        if ($rel && isset($rel->id)) $kelasId = $rel->id;
                    } elseif (isset($siswa->kelas) && is_object($siswa->kelas) && isset($siswa->kelas->id)) {
                        $kelasId = $siswa->kelas->id;
                    }
                } catch (\Throwable $e) {
                    Log::warning("Gagal ambil relasi kelas untuk siswa {$siswa->id}: " . $e->getMessage());
                }
            }

            // normalisasi nama hari (Indonesia)
            $dow = $now->dayOfWeek; // 0=Sunday
            $dayMap = [1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu',0=>'Minggu'];
            $hariNow = $dayMap[$dow] ?? null;

            $jadwals = collect();
            $jamMulaiPertama = null;
            $jamSelesaiTerakhir = null;

            if ($kelasId && $hariNow) {
                // cari jadwal dengan trim & case-insensitive matching pada kolom hari
                $jadwals = Jadwal::where('kelas_id', $kelasId)
                    ->whereRaw('LOWER(TRIM(hari)) = ?', [strtolower(trim($hariNow))])
                    ->get(['jam_mulai','jam_selesai','jenis']);
            }

            // fallback: kalau tidak ditemukan, coba cari jadwal kelas tanpa filter hari (ambil earliest/latest)
            if ($jadwals->isEmpty() && $kelasId) {
                Log::debug("Tidak ditemukan jadwal dengan nama hari '{$hariNow}' untuk kelas {$kelasId}. Mencari fallback jadwal untuk kelas.");
                $jadwals = Jadwal::where('kelas_id', $kelasId)
                    ->get(['jam_mulai','jam_selesai','jenis']);
            }

            $jadwalCount = $jadwals->count();

            if ($jadwals->isNotEmpty()) {
                // ambil jam mulai paling awal & jam selesai paling akhir (null-safe)
                $jamMulaiStr = $jadwals->whereNotNull('jam_mulai')->min('jam_mulai');
                $jamSelesaiStr = $jadwals->whereNotNull('jam_selesai')->max('jam_selesai');

                Log::debug('jadwal ditemukan', [
                    'kelas_id' => $kelasId,
                    'hari' => $hariNow,
                    'count' => $jadwalCount,
                    'jam_mulai_str' => $jamMulaiStr,
                    'jam_selesai_str' => $jamSelesaiStr
                ]);

                try {
                    if (!empty($jamMulaiStr)) {
                        // Carbon::parse fleksibel menangani 'H:i', 'H:i:s' atau datetime
                        $jamMulaiPertama = Carbon::parse($jamMulaiStr, 'Asia/Jakarta')->setDate($now->year,$now->month,$now->day);
                    }
                } catch (\Throwable $e) {
                    Log::warning("Gagal parse jam_mulai '{$jamMulaiStr}': " . $e->getMessage());
                    $jamMulaiPertama = null;
                }

                try {
                    if (!empty($jamSelesaiStr)) {
                        $jamSelesaiTerakhir = Carbon::parse($jamSelesaiStr, 'Asia/Jakarta')->setDate($now->year,$now->month,$now->day);
                    }
                } catch (\Throwable $e) {
                    Log::warning("Gagal parse jam_selesai '{$jamSelesaiStr}': " . $e->getMessage());
                    $jamSelesaiTerakhir = null;
                }
            } else {
                Log::debug('Tidak ada jadwal untuk kelas/hari ini (termasuk fallback).', ['kelas_id'=>$kelasId,'hari'=>$hariNow]);
            }

            $exists = Absensi::where('siswa_id', $siswa->id)
                ->where('tanggal', $tanggal)
                ->where('tipe_id', $mode_absen)
                ->exists();

            if ($exists) {
                if ($rfidModel) { $rfidModel->nokartu = null; $rfidModel->save(); }
                DB::commit();
                $payload = ['ok'=>false,'message'=>'Sudah absen sebelumnya.','nama'=>$siswa->nama,'tipe'=>$modeLabel];
                if (config('app.debug')) {
                    $payload['debug'] = [
                        'kelas_id'=>$kelasId,'hari'=>$hariNow,'jadwal_count'=>$jadwalCount,
                        'jam_mulai'=>$jamMulaiPertama?->toTimeString(),'jam_selesai'=>$jamSelesaiTerakhir?->toTimeString()
                    ];
                }
                return response()->json($payload, 200);
            }

           
            $statusToSave = 'hadir';
            if ($mode_absen === 1) {
            
                if ($jamMulaiPertama) {
                    if ($now->gt($jamMulaiPertama)) {
                        $statusToSave = 'telat';
                    } else {
                        $statusToSave = 'hadir';
                    }
                } else {
             
                    $statusToSave = 'hadir';
                }
            } else {
          
                if ($jamSelesaiTerakhir) {
                    $earliestPulang = $jamSelesaiTerakhir->copy()->subMinutes($this->pulangAllowanceMinutes);
                    if ($now->lt($earliestPulang)) {
                        if ($rfidModel) { $rfidModel->nokartu = null; $rfidModel->save(); }
                        DB::commit();
                        $payload = [
                            'ok'=>false,
                            'message'=>'Belum waktunya absen pulang. Absen pulang hanya diperbolehkan mulai '.$this->pulangAllowanceMinutes.' menit sebelum jam selesai.',
                            'nama'=>$siswa->nama,'tipe'=>$modeLabel,
                            'jam_sekarang'=>$now->toTimeString(),
                            'jam_selesai'=>$jamSelesaiTerakhir->toTimeString(),
                            'bisa_mulai_pulang'=>$earliestPulang->toTimeString()
                        ];
                        if (config('app.debug')) {
                            $payload['debug'] = ['kelas_id'=>$kelasId,'hari'=>$hariNow,'jadwal_count'=>$jadwalCount];
                        }
                        return response()->json($payload, 422);
                    } else {
                        $statusToSave = 'pulang';
                    }
                } else {
                    $statusToSave = 'pulang';
                }
            }

            Log::info('handleScan: creating absensi', [
                'siswa_id'=>$siswa->id,'nokartu'=>$nokartu,'tipe'=>$mode_absen,'tanggal'=>$tanggal,'jam'=>$jam,'status'=>$statusToSave,
                'kelas_id'=>$kelasId,'hari'=>$hariNow,
                'jam_mulai_pertama'=>$jamMulaiPertama?->toTimeString(),'jam_selesai_terakhir'=>$jamSelesaiTerakhir?->toTimeString()
            ]);

            try {
                DB::table('tipes')->updateOrInsert(
                    ['id' => $mode_absen],
                    ['mode' => $mode_absen, 'updated_at' => now(), 'created_at' => now()]
                );
            } catch (\Throwable $e) {
                Log::warning("Gagal memastikan row tipes untuk mode {$mode_absen}: " . $e->getMessage());
            }

            try {
                $abs = new Absensi();
                $abs->siswa_id = $siswa->id;
                $abs->tipe_id = $mode_absen;
                $abs->tanggal = $tanggal;
                $abs->status = $statusToSave;
                $abs->jam = $jam;
                $abs->save();
            } catch (\Throwable $saveEx) {
                Log::warning('Eloquent save failed, trying DB insert: ' . $saveEx->getMessage());
                DB::table('absensis')->insert([
                    'siswa_id' => $siswa->id,
                    'tipe_id' => $mode_absen,
                    'tanggal' => $tanggal,
                    'status' => $statusToSave,
                    'jam' => $jam
                ]);
            }

            // Jika telat, coba tambahkan pelanggaran (Violation)
            if ($statusToSave === 'telat') {
                try {
                    // cari Rule 'Terlambat' (cari berdasarkan slug atau nama), jika tidak ada buat default
                    $rule = null;
                    // coba cari berdasarkan slug jika kolom ada
                    try {
                        $rule = Rule::where('slug', 'telat')->first();
                    } catch (\Throwable $e) {
                        // jika kolom slug tidak ada, abaikan
                        $rule = null;
                    }
                    if (!$rule) {
                        $rule = Rule::where('name', 'like', '%Terlambat%')->first();
                    }
                    if (!$rule) {
                        // buat default rule jika memang tidak ada
                        $rule = Rule::firstOrCreate(
                            ['name' => 'Terlambat'],
                            ['points' => 1]
                        );
                    }

                    // buat catatan pelanggaran
                    $note = "Terlihat telat absen {$modeLabel} pada jam {$jam}";
                    $violationData = [
                        'siswa_id' => $siswa->id,
                        'rule_id' => $rule->id,
                        'points' => $rule->points ?? 1,
                        'reported_by' => Auth::id(),
                        'reported_name' => Auth::user()?->name ?? null,
                        'notes' => $note,
                        'occurred_at' => $now
                    ];

                    // Buat pelanggaran
                    Violation::create($violationData);

                    Log::info("Violation created for siswa {$siswa->id} for telat (rule {$rule->id}).");

                } catch (\Throwable $vEx) {
                    // jangan gagalkan seluruh transaksi jika pembuatan violation gagal
                    Log::warning("Gagal membuat violation saat siswa telat: " . $vEx->getMessage());
                }
            }

            if ($rfidModel) { $rfidModel->nokartu = null; $rfidModel->save(); }
            DB::commit();

            $payload = [
                'ok'=>true,'message'=>'Absen berhasil','nama'=>$siswa->nama,'status'=>$statusToSave,'tipe'=>$modeLabel,'tanggal'=>$tanggal,'jam'=>$jam
            ];
            if (config('app.debug')) {
                $payload['debug'] = [
                    'kelas_id'=>$kelasId,'hari'=>$hariNow,'jadwal_count'=>$jadwalCount,
                    'jam_mulai'=>$jamMulaiPertama?->toTimeString(),'jam_selesai'=>$jamSelesaiTerakhir?->toTimeString()
                ];
            }
            return response()->json($payload, 200);

        } catch (\Throwable $e) {
            DB::rollBack();
            try { if ($rfidModel) { $rfidModel->nokartu = null; $rfidModel->save(); } } catch (\Throwable $inner) { Log::warning('Gagal kosongkan rfid setelah error: '.$inner->getMessage()); }
            Log::error('handleScan error: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            $payload = ['ok'=>false,'message'=>'Server error saat memproses absen.'];
            if (config('app.debug')) {
                $payload['error'] = $e->getMessage();
                $payload['trace'] = collect(explode("\n",$e->getTraceAsString()))->slice(0,12)->values();
            }
            return response()->json($payload, 500);
        }
    }

    public function currentRfid(Request $request)
    {
        $rfid = Rfid::first();
        return response()->json(['nokartu' => $rfid ? $rfid->nokartu : null]);
    }

    public function byClass(Request $request)
    {
        $request->validate([
            'kelas_id' => 'required|integer|exists:kelas,id',
            'tanggal' => 'nullable|date',
        ]);

        $kelasId = (int)$request->input('kelas_id');
        $tanggal = $request->input('tanggal') ?? Carbon::now('Asia/Jakarta')->toDateString();

        $absensi = Absensi::where('tanggal', $tanggal)
            ->whereHas('siswa', function($q) use ($kelasId) {
                $q->where('kelas_id', $kelasId);
            })
            ->with([
                'siswa' => function($q) {
                    $q->select('id','nama','nis','kelas_id');
                },
                'siswa.kelas' => function($q) {
                    // pastikan kolom nama kelas sesuai dengan nama kolom di tabel kelas
                    $q->select('id','nama_kelas');
                }
            ])
            ->orderBy('jam')
            ->get()
            ->map(function($a) {
                return [
                    'id' => $a->id,
                    'siswa_id' => $a->siswa_id,
                    'nama' => $a->siswa->nama ?? null,
                    'nis' => $a->siswa->nis ?? null,
                    'status' => $a->status,
                    'tipe_id' => $a->tipe_id,
                    'jam' => $a->jam,
                    'tanggal' => $a->tanggal,
                ];
            });

        return response()->json(['ok' => true, 'tanggal' => $tanggal, 'kelas_id' => $kelasId, 'count' => $absensi->count(), 'data' => $absensi]);
    }

    public function kirimkartu(Request $request, $nokartu = null)
    {
        $nokartu = $nokartu ?? $request->input('nokartu');
        if (!$nokartu) {
            return response()->json(['status' => 'error', 'message' => 'nokartu kosong'], 400);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Kartu diterima',
            'nokartu' => $nokartu
        ], 200);
    }

    public function rekap(Request $request)
    {
        $request->validate([
            'kelas_id' => 'nullable|integer|exists:kelas,id',
            'status' => 'nullable|array',
            'status.*' => 'nullable|string',
            'tanggal_from' => 'nullable|date',
            'tanggal_to' => 'nullable|date',
            'per_page' => 'nullable|integer',
            'page' => 'nullable|integer',
        ]);

        $kelasId = $request->input('kelas_id');
        $statuses = $request->input('status', []); // array of statuses
        $from = $request->input('tanggal_from');
        $to = $request->input('tanggal_to');

        // jika salah satu tanggal diisi, normalisasi agar both terisi (jika hanya satu)
        if ($from && !$to) $to = $from;
        if ($to && !$from) $from = $to;

        // bangun query dasar (jangan ->get() dulu)
        $query = Absensi::with(['siswa' => function($q){ $q->select('id','nama','nis','kelas_id'); }])
            ->when($kelasId, function($q) use ($kelasId) {
                $q->whereHas('siswa', function($q2) use ($kelasId) {
                    $q2->where('kelas_id', $kelasId);
                });
            })
            ->when($from && $to, function($q) use ($from, $to) {
                $q->whereBetween('tanggal', [$from, $to]);
            })
            ->when(!empty($statuses), function($q) use ($statuses) {
                $q->whereIn('status', $statuses);
            })
            ->orderBy('tanggal', 'asc')
            ->orderBy('jam', 'asc');

        // ringkasan counts per status (berdasarkan filter yang dipilih)
        $countsQuery = (clone $query)
            ->select(DB::raw('status, count(*) as total'))
            ->groupBy('status');

        $counts = $countsQuery->get()->pluck('total','status');

        // pagination (default per_page supaya tidak ambil seluruh DB sekaligus)
        $perPage = (int) $request->input('per_page', 200);
        $data = $query->paginate($perPage)->appends($request->except('page'));

        // respons JSON untuk AJAX
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'meta' => [
                    'from' => $from,
                    'to' => $to,
                    'kelas_id' => $kelasId,
                    'statuses' => $statuses,
                    'counts' => $counts,
                    'total' => $data->total(),
                    'per_page' => $data->perPage(),
                    'current_page' => $data->currentPage()
                ],
                // kirim item sebagai array agar JS mudah pakai
                'data' => $data->items()
            ]);
        }

        // export CSV bila diminta
        if ($request->input('export') === 'excel') {
            $rows = $query->get()->map(function($a){
                return [
                    'tanggal' => $a->tanggal,
                    'jam' => $a->jam,
                    'nama' => $a->siswa->nama ?? '',
                    'nis' => $a->siswa->nis ?? '',
                    'kelas_id' => $a->siswa->kelas_id ?? '',
                    'tipe_id' => $a->tipe_id,
                    'status' => $a->status,
                ];
            });

            $filename = 'rekap-absensi-'.now()->format('YmdHis').'.csv';
            $handle = fopen('php://memory','w');
            fputcsv($handle, ['tanggal','jam','nama','nis','kelas_id','tipe_id','status']);
            foreach ($rows as $r) {
                fputcsv($handle, $r);
            }
            rewind($handle);
            $content = stream_get_contents($handle);
            fclose($handle);

            return response($content, 200, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename={$filename}",
            ]);
        }

        // render blade view
        $kelasList = DB::table('kelas')->select('id','nama_kelas')->get();
        return view('absen.rekap', [
            'data' => $data,
            'counts' => $counts,
            'kelasList' => $kelasList,
            'filters' => ['from'=>$from,'to'=>$to,'kelas_id'=>$kelasId,'statuses'=>$statuses]
        ]);
    }
}
