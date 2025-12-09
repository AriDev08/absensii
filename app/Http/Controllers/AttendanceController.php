<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Attendance;
use App\Models\Siswa;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Sekolah;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    /**
     * Show create form.
     * Kelas tidak dipilih oleh user — diambil dari auth user (auth()->user()->kelas_id)
     * atau dari relasi Siswa where user_id = auth()->id()
     */
    public function create(Request $request)
    {
        $user = $request->user();

        // try get kelas id from user directly
        $kelasId = $user->kelas_id ?? null;

        // fallback: if there's a Siswa model that links to this user, get its kelas_id
        if (!$kelasId) {
            try {
                $s = Siswa::where('user_id', $user->id)->first();
                if ($s) $kelasId = $s->kelas_id ?? null;
            } catch (\Throwable $e) {
                Log::warning('Error fetching siswa for user '.$user->id.': '.$e->getMessage());
            }
        }

        // If still no kelas_id, render view with error (admin must assign kelas to user)
        if (!$kelasId) {
            return view('attendances.create', [
                'kelas' => null,
                'students' => collect(),
                'jam_mulai' => null,
                'jam_selesai' => null,
                'error' => 'Tidak dapat menentukan kelas Anda. Pastikan akun memiliki kelas terkait (kelas_id) atau siswa terkait dengan user_id.',
            ]);
        }

        // fetch kelas model
        $kelas = Kelas::find($kelasId);

        // get students in that class (server-side) — show preview
        $students = Siswa::where('kelas_id', $kelasId)->select('id','nama','user_id')->orderBy('nama')->get();

        // compute schedule defaults for hari ini (earliest jam_mulai, latest jam_selesai)
        $now = Carbon::now();
        $dow = $now->dayOfWeek; // 0 = Sunday
        $dayMap = [1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu',0=>'Minggu'];
        $hariNow = $dayMap[$dow] ?? null;

        $jadwals = Jadwal::where('kelas_id', $kelasId)
            ->when($hariNow, fn($q) => $q->whereRaw('LOWER(TRIM(hari)) = ?', [strtolower(trim($hariNow))]))
            ->get(['jam_mulai','jam_selesai']);

        if ($jadwals->isEmpty()) {
            $jadwals = Jadwal::where('kelas_id', $kelasId)->get(['jam_mulai','jam_selesai']);
        }

        $jamMulai = null;
        $jamSelesai = null;
        foreach ($jadwals as $j) {
            if (!empty($j->jam_mulai)) {
                try {
                    $p = Carbon::parse($j->jam_mulai);
                    if ($jamMulai === null || $p->lt(Carbon::parse($jamMulai))) $jamMulai = $p->format('H:i');
                } catch (\Throwable $e) {}
            }
            if (!empty($j->jam_selesai)) {
                try {
                    $p2 = Carbon::parse($j->jam_selesai);
                    if ($jamSelesai === null || $p2->gt(Carbon::parse($jamSelesai))) $jamSelesai = $p2->format('H:i');
                } catch (\Throwable $e) {}
            }
        }

        return view('attendances.create', [
            'kelas' => $kelas,
            'students' => $students,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'error' => null,
        ]);
    }

    /**
     * AJAX endpoint: find nearest Sekolah for given lat/lng
     * Returns JSON: { success, nearest: {id, latitude, longitude, radius}, distance_m }
     */
    public function nearestSchool(Request $request)
    {
        $lat = $request->query('lat');
        $lng = $request->query('lng');

        if (is_null($lat) || is_null($lng)) {
            return response()->json(['success'=>false,'message'=>'lat & lng diperlukan'], 200);
        }

        // get all schools with coords
        $sekolahs = Sekolah::whereNotNull('latitude')->whereNotNull('longitude')->get();

        if ($sekolahs->isEmpty()) {
            return response()->json(['success'=>false,'message'=>'Belum ada data lokasi sekolah di server.'], 200);
        }

        // helper distance (meters)
        $distanceFn = function($lat1,$lon1,$lat2,$lon2){
            $R = 6371000.0;
            $dLat = deg2rad($lat2 - $lat1);
            $dLon = deg2rad($lon2 - $lon1);
            $a = sin($dLat/2)*sin($dLat/2) + cos(deg2rad($lat1))*cos(deg2rad($lat2))*sin($dLon/2)*sin($dLon/2);
            $c = 2 * atan2(sqrt($a), sqrt(1-$a));
            return $R * $c;
        };

        $nearest = null;
        $nearestDistance = PHP_INT_MAX;
        foreach ($sekolahs as $s) {
            $sLat = (float) $s->latitude;
            $sLng = (float) $s->longitude;
            $d = $distanceFn((float)$lat,(float)$lng,(float)$sLat,(float)$sLng);
            if ($d < $nearestDistance) {
                $nearestDistance = $d;
                $nearest = $s;
            }
        }

        if (!$nearest) {
            return response()->json(['success'=>false,'message'=>'Tidak menemukan sekolah terdekat.'], 200);
        }

        return response()->json([
            'success' => true,
            'nearest' => [
                'id' => $nearest->id,
                'name' => $nearest->school_name ?? $nearest->name ?? null,
                'latitude' => (float)$nearest->latitude,
                'longitude' => (float)$nearest->longitude,
                'radius' => (int)($nearest->radius ?? 50),
            ],
            'distance_m' => round($nearestDistance, 2),
        ], 200);
    }

    /**
     * Store attendance for all students in authenticated user's class.
     * Request must include: check_in_lat, check_in_lng (front-end auto filled), optional check_out_lat/lng (we will reuse check_in if missing),
     * and nearest_school_id/radius (returned by nearestSchool) — but we also compute distance if school provided.
     *
     * Date is set to today automatically. Jam masuk & pulang are taken from jadwal (same logic as create()).
     */
    public function store(Request $request)
    {
        $user = $request->user();

        // determine kelas_id same way as create()
        $kelasId = $user->kelas_id ?? null;
        if (!$kelasId) {
            $s = Siswa::where('user_id', $user->id)->first();
            if ($s) $kelasId = $s->kelas_id ?? null;
        }

        if (!$kelasId) {
            return back()->withInput()->withErrors(['msg' => 'Tidak dapat menentukan kelas Anda.']);
        }

        // minimal validation for lat/lng
        $request->validate([
            'check_in_lat' => 'required|numeric',
            'check_in_lng' => 'required|numeric',
            'check_out_lat' => 'nullable|numeric',
            'check_out_lng' => 'nullable|numeric',
            'nearest_school_id' => 'nullable|integer',
            'nearest_school_radius' => 'nullable|integer',
            'location_name' => 'nullable|string|max:191',
            'reason' => 'nullable|string',
        ]);

        $ciLat = $request->input('check_in_lat');
        $ciLng = $request->input('check_in_lng');
        $coLat = $request->input('check_out_lat') ?? $ciLat;
        $coLng = $request->input('check_out_lng') ?? $ciLng;
        $nearestSchoolId = $request->input('nearest_school_id');
        $nearestSchoolRadius = $request->input('nearest_school_radius');
        $locationName = $request->input('location_name');
        $reason = $request->input('reason');

        // compute jam from jadwal for kelas hari ini
        $now = Carbon::now();
        $date = $now->toDateString();
        $dow = $now->dayOfWeek;
        $dayMap = [1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu',0=>'Minggu'];
        $hariNow = $dayMap[$dow] ?? null;

        $jadwals = Jadwal::where('kelas_id', $kelasId)
            ->when($hariNow, fn($q) => $q->whereRaw('LOWER(TRIM(hari)) = ?', [strtolower(trim($hariNow))]))
            ->get(['jam_mulai','jam_selesai']);

        if ($jadwals->isEmpty()) {
            $jadwals = Jadwal::where('kelas_id', $kelasId)->get(['jam_mulai','jam_selesai']);
        }

        $jamMulai = null;
        $jamSelesai = null;
        foreach ($jadwals as $j) {
            if (!empty($j->jam_mulai)) {
                try {
                    $p = Carbon::parse($j->jam_mulai);
                    if ($jamMulai === null || $p->lt(Carbon::parse($jamMulai))) $jamMulai = $p->format('H:i');
                } catch (\Throwable $e) {}
            }
            if (!empty($j->jam_selesai)) {
                try {
                    $p2 = Carbon::parse($j->jam_selesai);
                    if ($jamSelesai === null || $p2->gt(Carbon::parse($jamSelesai))) $jamSelesai = $p2->format('H:i');
                } catch (\Throwable $e) {}
            }
        }

        // create timestamps
        $checkInTimestamp = $jamMulai ? Carbon::createFromFormat('Y-m-d H:i', $date . ' ' . $jamMulai, config('app.timezone')) : $now;
        $checkOutTimestamp = $jamSelesai ? Carbon::createFromFormat('Y-m-d H:i', $date . ' ' . $jamSelesai, config('app.timezone')) : null;

        DB::beginTransaction();
        try {
            $students = Siswa::where('kelas_id', $kelasId)->get();
            if ($students->isEmpty()) {
                return back()->withInput()->withErrors(['msg' => 'Tidak ditemukan siswa pada kelas ini.']);
            }

            $created = [];
            $skippedNoUser = [];
            $skippedExists = [];

            // If nearestSchoolId present, fetch school to compute distance
            $nearest = null;
            $nearestDistance = null;
            if ($nearestSchoolId) {
                $nearest = Sekolah::find($nearestSchoolId);
                if ($nearest) {
                    $nearestDistance = $this->distanceMeters((float)$ciLat,(float)$ciLng,(float)$nearest->latitude,(float)$nearest->longitude);
                }
            }

            foreach ($students as $s) {
                $userId = $s->user_id ?? null;
                if (!$userId) {
                    $skippedNoUser[] = ['siswa_id'=>$s->id,'nama'=>$s->nama];
                    continue;
                }

                // skip duplicate user_id + date
                $exists = Attendance::where('user_id', $userId)->where('date', $date)->exists();
                if ($exists) {
                    $skippedExists[] = ['siswa_id'=>$s->id,'nama'=>$s->nama];
                    continue;
                }

                $att = new Attendance();
                $att->user_id = $userId;
                $att->date = $date;
                $att->check_in_time = $checkInTimestamp;
                if ($checkOutTimestamp) $att->check_out_time = $checkOutTimestamp;

                if (Schema::hasColumn($att->getTable(), 'check_in_lat')) $att->check_in_lat = $ciLat;
                if (Schema::hasColumn($att->getTable(), 'check_in_lng')) $att->check_in_lng = $ciLng;
                if (Schema::hasColumn($att->getTable(), 'check_out_lat')) $att->check_out_lat = $coLat;
                if (Schema::hasColumn($att->getTable(), 'check_out_lng')) $att->check_out_lng = $coLng;

                // store nearest school info if columns exist
                if (!is_null($nearest) && Schema::hasColumn($att->getTable(), 'school_id')) $att->school_id = $nearest->id;
                if (!is_null($nearest) && Schema::hasColumn($att->getTable(), 'school_radius')) $att->school_radius = $nearest->radius ?? null;
                if (!is_null($nearestDistance) && Schema::hasColumn($att->getTable(), 'distance_m')) $att->distance_m = round($nearestDistance,2);

                if (Schema::hasColumn($att->getTable(), 'location_name') && $locationName) $att->location_name = $locationName;
                if (Schema::hasColumn($att->getTable(), 'reason') && $reason) $att->reason = $reason;

                $att->save();
                $created[] = ['siswa_id'=>$s->id,'nama'=>$s->nama,'user_id'=>$userId];
            }

            DB::commit();

            $msg = count($created) . ' attendance dibuat untuk kelas.';
            if (count($skippedExists)) $msg .= ' ' . count($skippedExists) . ' siswa dilewati (sudah ada hari ini).';
            if (count($skippedNoUser)) $msg .= ' ' . count($skippedNoUser) . ' siswa dilewati (tidak punya user_id).';

            return redirect()->route('attendances.create')->with('success', $msg);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('store attendances by class error: ' . $e->getMessage());
            return back()->withInput()->withErrors(['msg' => 'Gagal menyimpan attendance: ' . $e->getMessage()]);
        }
    }

    // helper: haversine meters
    protected function distanceMeters($lat1, $lon1, $lat2, $lon2)
    {
        $R = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat/2)*sin($dLat/2) + cos(deg2rad($lat1))*cos(deg2rad($lat2))*sin($dLon/2)*sin($dLon/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        return $R * $c;
    }
}
