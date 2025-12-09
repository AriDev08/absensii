<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Siswa;
use App\Models\Jadwal;
use App\Models\Absensi;
use App\Models\Sekolah;
use App\Models\Violation;
use App\Models\Rule;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class AbsensiapiController extends Controller
{
    protected $pulangAllowanceMinutes = 5;

    protected function distanceMeters($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000; // meters
        $latFrom = deg2rad((float)$lat1);
        $lonFrom = deg2rad((float)$lon1);
        $latTo = deg2rad((float)$lat2);
        $lonTo = deg2rad((float)$lon2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $a = sin($latDelta / 2) * sin($latDelta / 2) +
             cos($latFrom) * cos($latTo) *
             sin($lonDelta / 2) * sin($lonDelta / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    public function today(Request $request)
    {
        $user = $request->user();
        if (!$user || ! $user->siswa_id) {
            return response()->json(['success' => false, 'message' => 'User tidak memiliki relasi siswa.'], 403);
        }

        $siswaId = $user->siswa_id;
        $now = Carbon::now('Asia/Jakarta');
        $tanggal = $now->toDateString();

        $in = Absensi::where('siswa_id', $siswaId)->where('tanggal', $tanggal)->where('tipe_id', 1)->latest('id')->first();
        $out = Absensi::where('siswa_id', $siswaId)->where('tanggal', $tanggal)->where('tipe_id', 2)->latest('id')->first();

        $payload = [
            'success' => true,
            'check_in_time' => $in ? $in->jam : null,
            'check_out_time' => $out ? $out->jam : null,
            'status' => $in ? $in->status : ($out ? $out->status : null),
            'reason' => $in ? ($in->reason ?? null) : null,
            // gunakan kolom check_in_lat / check_in_lng jika ada
            'check_in_lat' => $in && Schema::hasColumn((new Absensi())->getTable(),'check_in_lat') ? $in->check_in_lat : null,
            'check_in_lng' => $in && Schema::hasColumn((new Absensi())->getTable(),'check_in_lng') ? $in->check_in_lng : null,
            'check_out_lat' => $out && Schema::hasColumn((new Absensi())->getTable(),'check_out_lat') ? $out->check_out_lat : null,
            'check_out_lng' => $out && Schema::hasColumn((new Absensi())->getTable(),'check_out_lng') ? $out->check_out_lng : null,
            'location_name' => $in ? ($in->location_name ?? null) : null,
        ];

        return response()->json($payload, 200);
    }

    public function checkIn(Request $request)
    {
        return $this->processApiAttendance($request, 1);
    }

    public function checkOut(Request $request)
    {
        return $this->processApiAttendance($request, 2);
    }

    protected function processApiAttendance(Request $request, int $mode_absen)
    {
        $user = $request->user();
        if (!$user || ! $user->siswa_id) {
            return response()->json(['success' => false, 'message' => 'User tidak terkait siswa.'], 403);
        }

        $validator = Validator::make($request->all(), [
            // terima kedua format
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'lat' => 'nullable|numeric',
            'lng' => 'nullable|numeric',
            'location_name' => 'nullable|string',
            'reason' => 'nullable|string',
            'accuracy' => 'nullable|numeric',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Format input tidak valid.', 'errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        try {
            $siswa = Siswa::find($user->siswa_id);
            if (!$siswa) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Siswa tidak ditemukan.'], 404);
            }

            $now = Carbon::now('Asia/Jakarta');
            $tanggal = $now->toDateString();
            $jam = $now->toTimeString();

            // ambil koordinat dari salah satu key
            $lat = $request->input('latitude') ?? $request->input('lat');
            $lng = $request->input('longitude') ?? $request->input('lng');
            $accuracy = $request->input('accuracy') ?? null;

            $nearest = null;
            $nearestDistance = null;
            $allowedRadius = null;
            $coordsAvailable = false; // flag apakah ada sekolah dengan koordinat di DB

            // LOCATION CHECK (jika koordinat tersedia dari client)
            if (!is_null($lat) && !is_null($lng)) {
                // ambil semua sekolah (supaya kita tahu kalau ada sekolah tapi belum punya coords)
                $allSekolahs = Sekolah::all();

                // subset sekolah yang punya koordinat valid (non-null & numeric)
                $sekolahsWithCoords = $allSekolahs->filter(function($s) {
                    return !is_null($s->latitude) && !is_null($s->longitude) && $s->latitude !== '' && $s->longitude !== '';
                })->values();

                if ($sekolahsWithCoords->isEmpty()) {
                    // -- PERUBAHAN: jangan langsung error. Jika tidak ada sekolah dengan koordinat,
                    // kita melewatkan pemeriksaan geofence dan tetap melanjutkan penyimpanan absensi.
                    $coordsAvailable = false;
                    Log::info('Tidak ada sekolah dengan koordinat di DB. Melewatkan verifikasi geofence.');
                } else {
                    $coordsAvailable = true;
                    $nearestDistance = PHP_INT_MAX;
                    foreach ($sekolahsWithCoords as $s) {
                        // pastikan cast ke float (karena DB mungkin string)
                        $sLat = (float) $s->latitude;
                        $sLng = (float) $s->longitude;
                        $d = $this->distanceMeters((float)$lat, (float)$lng, $sLat, $sLng);
                        if ($d < $nearestDistance) {
                            $nearestDistance = $d;
                            $nearest = $s;
                        }
                    }

                    if ($nearest === null) {
                        DB::rollBack();
                        return response()->json(['success' => false, 'message' => 'Tidak menemukan sekolah terdekat.'], 422);
                    }

                    $allowedRadius = (int)($nearest->radius ?? 50);

                    // Jika user berada di luar radius -> tolak, sertakan info jarak + sekolah
                    if ($nearestDistance > $allowedRadius) {
                        DB::rollBack();
                        $payload = [
                            'success' => false,
                            'message' => 'Anda di luar jangkauan sekolah.',
                            'nearest_school' => [
                                'id' => $nearest->id,
                                'name' => $nearest->school_name ?? $nearest->name ?? null,
                                'latitude' => is_null($nearest->latitude) ? null : (float)$nearest->latitude,
                                'longitude' => is_null($nearest->longitude) ? null : (float)$nearest->longitude,
                                'radius' => $allowedRadius,
                            ],
                            'distance_m' => (float) round($nearestDistance, 2),
                            'allowed_radius_m' => $allowedRadius,
                            'provided' => [
                                'latitude' => (float)$lat,
                                'longitude' => (float)$lng,
                                'accuracy' => is_null($accuracy) ? null : (float)$accuracy,
                            ],
                        ];
                        if (config('app.debug')) {
                            $payload['debug'] = [
                                'nearest_distance_calc' => $nearestDistance,
                            ];
                        }
                        return response()->json($payload, 403);
                    }

                    // isi location_name otomatis jika belum diisi dan kolom ada
                    if (!$request->filled('location_name') && Schema::hasColumn((new Absensi())->getTable(), 'location_name')) {
                        $request->merge(['location_name' => $nearest->school_name ?? $nearest->name ?? null]);
                    }
                }
            } else {
                // tidak ada koordinat dari client - tidak perlu verifikasi lokasi
                Log::info('Client tidak mengirim koordinat. Melewatkan verifikasi geofence.');
            }

            // ambil kelas_id robust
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

            // hari sekarang dan jadwal
            $dow = $now->dayOfWeek; // 0=Sunday
            $dayMap = [1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu',0=>'Minggu'];
            $hariNow = $dayMap[$dow] ?? null;

            $jadwals = collect();
            $jamMulaiPertama = null;
            $jamSelesaiTerakhir = null;

            if ($kelasId && $hariNow) {
                $jadwals = Jadwal::where('kelas_id', $kelasId)
                    ->whereRaw('LOWER(TRIM(hari)) = ?', [strtolower(trim($hariNow))])
                    ->get(['jam_mulai','jam_selesai','jenis']);
            }

            if ($jadwals->isEmpty() && $kelasId) {
                $jadwals = Jadwal::where('kelas_id', $kelasId)->get(['jam_mulai','jam_selesai','jenis']);
            }

            if ($jadwals->isNotEmpty()) {
                $jamMulaiStr = $jadwals->whereNotNull('jam_mulai')->min('jam_mulai');
                $jamSelesaiStr = $jadwals->whereNotNull('jam_selesai')->max('jam_selesai');

                try {
                    if (!empty($jamMulaiStr)) {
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
            }

            // cek duplikasi absen hari ini (tipe masuk/pulang)
            $exists = Absensi::where('siswa_id', $siswa->id)
                ->where('tanggal', $tanggal)
                ->where('tipe_id', $mode_absen)
                ->exists();

            if ($exists) {
                DB::commit();
                $payload = ['ok' => false, 'message' => 'Sudah absen sebelumnya.', 'nama' => $siswa->nama, 'tipe' => ($mode_absen === 1 ? 'masuk' : 'pulang')];
                if (config('app.debug')) {
                    $payload['debug'] = [
                        'kelas_id'=>$kelasId,'hari'=>$hariNow,
                        'jam_mulai'=>$jamMulaiPertama?->toTimeString(),'jam_selesai'=>$jamSelesaiTerakhir?->toTimeString()
                    ];
                }
                return response()->json($payload, 200);
            }

            // tentukan status untuk disimpan (hadir/telat/pulang)
            $statusToSave = 'hadir';
            if ($mode_absen === 1) {
                if ($jamMulaiPertama) {
                    $statusToSave = $now->gt($jamMulaiPertama) ? 'telat' : 'hadir';
                } else {
                    $statusToSave = 'hadir';
                }
            } else {
                if ($jamSelesaiTerakhir) {
                    $earliestPulang = $jamSelesaiTerakhir->copy()->subMinutes($this->pulangAllowanceMinutes);
                    if ($now->lt($earliestPulang)) {
                        DB::commit();
                        $payload = [
                            'ok'=>false,
                            'message'=>'Belum waktunya absen pulang. Absen pulang hanya diperbolehkan mulai '.$this->pulangAllowanceMinutes.' menit sebelum jam selesai.',
                            'nama'=>$siswa->nama,'tipe'=>'pulang',
                            'jam_sekarang'=>$now->toTimeString(),
                            'jam_selesai'=>$jamSelesaiTerakhir->toTimeString(),
                            'bisa_mulai_pulang'=>$earliestPulang->toTimeString()
                        ];
                        if (config('app.debug')) {
                            $payload['debug'] = ['kelas_id'=>$kelasId,'hari'=>$hariNow];
                        }
                        return response()->json($payload, 422);
                    } else {
                        $statusToSave = 'pulang';
                    }
                } else {
                    $statusToSave = 'pulang';
                }
            }

            // pastikan tabel tipes ada barangkali
            try {
                DB::table('tipes')->updateOrInsert(
                    ['id' => $mode_absen],
                    array_merge(['mode' => $mode_absen], Schema::hasColumn('tipes', 'created_at') ? ['updated_at' => now(), 'created_at' => now()] : [])
                );
            } catch (\Throwable $e) {
                Log::warning("Gagal memastikan row tipes untuk mode {$mode_absen}: " . $e->getMessage());
            }

            // simpan Absensi (Eloquent) — periksa kolom sebelum assign
            $usedFallbackInsert = false;
            try {
                $abs = new Absensi();
                $abs->siswa_id = $siswa->id;
                $abs->tipe_id = $mode_absen;
                $abs->tanggal = $tanggal;
                $abs->status = $statusToSave;
                $abs->jam = $jam;

                if ($mode_absen === 1) {
                    if (Schema::hasColumn($abs->getTable(), 'check_in_lat') && !is_null($lat)) $abs->check_in_lat = (float)$lat;
                    if (Schema::hasColumn($abs->getTable(), 'check_in_lng') && !is_null($lng)) $abs->check_in_lng = (float)$lng;
                    if (Schema::hasColumn($abs->getTable(), 'distance_m') && !is_null($nearestDistance)) $abs->distance_m = round($nearestDistance,2);
                    if (Schema::hasColumn($abs->getTable(), 'check_in_accuracy') && !is_null($accuracy)) $abs->check_in_accuracy = (float)$accuracy;
                } else {
                    if (Schema::hasColumn($abs->getTable(), 'check_out_lat') && !is_null($lat)) $abs->check_out_lat = (float)$lat;
                    if (Schema::hasColumn($abs->getTable(), 'check_out_lng') && !is_null($lng)) $abs->check_out_lng = (float)$lng;
                    if (Schema::hasColumn($abs->getTable(), 'distance_checkout_m') && !is_null($nearestDistance)) $abs->distance_checkout_m = round($nearestDistance,2);
                    if (Schema::hasColumn($abs->getTable(), 'check_out_accuracy') && !is_null($accuracy)) $abs->check_out_accuracy = (float)$accuracy;
                }

                if (Schema::hasColumn($abs->getTable(), 'location_name') && $request->filled('location_name')) $abs->location_name = $request->input('location_name');
                if (Schema::hasColumn($abs->getTable(), 'reason') && $request->filled('reason')) $abs->reason = $request->input('reason');

                $abs->save();
            } catch (\Throwable $saveEx) {
                Log::warning('Eloquent save failed, trying DB insert: ' . $saveEx->getMessage());
                $usedFallbackInsert = true;
                $insertData = [
                    'siswa_id' => $siswa->id,
                    'tipe_id' => $mode_absen,
                    'tanggal' => $tanggal,
                    'status' => $statusToSave,
                    'jam' => $jam
                ];
                if ($mode_absen === 1) {
                    if (!is_null($lat)) $insertData['check_in_lat'] = $lat;
                    if (!is_null($lng)) $insertData['check_in_lng'] = $lng;
                    if (!is_null($nearestDistance) && Schema::hasColumn((new Absensi())->getTable(),'distance_m')) $insertData['distance_m'] = round($nearestDistance,2);
                    if (!is_null($accuracy) && Schema::hasColumn((new Absensi())->getTable(),'check_in_accuracy')) $insertData['check_in_accuracy'] = $accuracy;
                } else {
                    if (!is_null($lat)) $insertData['check_out_lat'] = $lat;
                    if (!is_null($lng)) $insertData['check_out_lng'] = $lng;
                    if (!is_null($nearestDistance) && Schema::hasColumn((new Absensi())->getTable(),'distance_checkout_m')) $insertData['distance_checkout_m'] = round($nearestDistance,2);
                    if (!is_null($accuracy) && Schema::hasColumn((new Absensi())->getTable(),'check_out_accuracy')) $insertData['check_out_accuracy'] = $accuracy;
                }
                if ($request->filled('location_name')) $insertData['location_name'] = $request->input('location_name');
                if ($request->filled('reason')) $insertData['reason'] = $request->input('reason');
                DB::table((new Absensi())->getTable())->insert($insertData);
            }

            // jika telat tambahkan violation (jika ingin)
            if ($statusToSave === 'telat') {
                try {
                    $rule = null;
                    try {
                        $rule = Rule::where('slug', 'telat')->first();
                    } catch (\Throwable $e) {
                        $rule = null;
                    }
                    if (!$rule) {
                        $rule = Rule::where('name', 'like', '%Terlambat%')->first();
                    }
                    if (!$rule) {
                        $rule = Rule::firstOrCreate(['name' => 'Terlambat'], ['points' => 1]);
                    }

                    $note = "Terlihat telat absen " . ($mode_absen === 1 ? 'masuk' : 'pulang') . " pada jam {$jam}";
                    $violationData = [
                        'siswa_id' => $siswa->id,
                        'rule_id' => $rule->id,
                        'points' => $rule->points ?? 1,
                        'reported_by' => $user->id ?? null,
                        'reported_name' => $user->name ?? null,
                        'notes' => $note,
                        'occurred_at' => $now
                    ];

                    Violation::create($violationData);
                } catch (\Throwable $vEx) {
                    Log::warning("Gagal membuat violation saat siswa telat: " . $vEx->getMessage());
                }
            }

            DB::commit();

            $payload = [
                'ok' => true,
                'message' => 'Absen berhasil',
                'nama' => $siswa->nama,
                'status' => $statusToSave,
                'tipe' => ($mode_absen === 1 ? 'masuk' : 'pulang'),
                'tanggal' => $tanggal,
                'jam' => $jam,
            ];

            // sertakan informasi sekolah & jarak jika tersedia
            if (!is_null($nearest) && !is_null($nearestDistance)) {
                $payload['nearest_school'] = [
                    'id' => $nearest->id,
                    'name' => $nearest->school_name ?? $nearest->name ?? null,
                    'latitude' => is_null($nearest->latitude) ? null : (float)$nearest->latitude,
                    'longitude' => is_null($nearest->longitude) ? null : (float)$nearest->longitude,
                    'radius' => (int)($nearest->radius ?? 50),
                ];
                $payload['distance_m'] = (float) round($nearestDistance,2);
            } else {
                // Bila tidak ada koordinat sekolah di DB, sertakan info kecil bila debug aktif
                if (config('app.debug')) {
                    $payload['info'] = 'Tidak ada sekolah dengan koordinat di DB — absen disimpan tanpa verifikasi geofence.';
                }
            }

            if (config('app.debug')) {
                $payload['debug'] = [
                    'kelas_id'=>$kelasId,'hari'=>$hariNow,
                    'jam_mulai'=>$jamMulaiPertama?->toTimeString(),'jam_selesai'=>$jamSelesaiTerakhir?->toTimeString(),
                    'used_fallback_insert' => $usedFallbackInsert,
                    'coords_available' => $coordsAvailable,
                ];
            }

            return response()->json($payload, 200);

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('processApiAttendance error: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            $payload = ['ok' => false, 'message' => 'Server error saat memproses absen.'];
            if (config('app.debug')) {
                $payload['error'] = $e->getMessage();
                $payload['trace'] = collect(explode("\n", $e->getTraceAsString()))->slice(0, 8)->values();
            }
            return response()->json($payload, 500);
        }
    }

    public function submitLeave(Request $request)
    {
        $user = $request->user();
        if (!$user || ! $user->siswa_id) {
            return response()->json(['success' => false, 'message' => 'User tidak terkait siswa.'], 403);
        }

        $request->validate(['type' => 'required|string', 'reason' => 'required|string']);

        DB::beginTransaction();
        try {
            $siswa = Siswa::find($user->siswa_id);
            if (!$siswa) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Siswa tidak ditemukan.'], 404);
            }

            $now = Carbon::now('Asia/Jakarta');
            $tanggal = $now->toDateString();

            $existsAny = Absensi::where('siswa_id', $siswa->id)->where('tanggal', $tanggal)->exists();
            if ($existsAny) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Sudah ada data absensi hari ini.'], 200);
            }

            $abs = new Absensi();
            $abs->siswa_id = $siswa->id;
            $abs->tipe_id = 1;
            $abs->tanggal = $tanggal;
            $abs->jam = $now->toTimeString();
            $abs->status = strtolower($request->input('type'));
            if (Schema::hasColumn($abs->getTable(), 'reason')) $abs->reason = $request->input('reason');
            $abs->save();

            DB::commit();

            return response()->json(['success' => true, 'message' => 'Pengajuan izin/sakit berhasil.'], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('submitLeave error: '.$e->getMessage());
            return response()->json(['success'=>false,'message'=>'Server error saat mengajukan izin.'], 500);
        }
    }
}
