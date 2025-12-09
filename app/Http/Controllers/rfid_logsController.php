<?php

namespace App\Http\Controllers;

use App\Models\rfid_logs;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class rfid_logsController extends Controller
{
    // Web: list logs with filter
    public function index(Request $request)
    {
        $q = rfid_logs::with('siswa')->latest();

        if ($request->filled('nokartu')) {
            $q->where('nokartu', 'like', '%'.$request->nokartu.'%');
        }
        if ($request->filled('siswa')) {
            $q->whereHas('siswa', fn($s) => $s->where('nama','like','%'.$request->siswa.'%'));
        }
        if ($request->filled('from')) {
            $q->whereDate('created_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $q->whereDate('created_at', '<=', $request->to);
        }

        $logs = $q->paginate(25)->appends($request->query());

        return view('rfid.logs.index', compact('logs'));
    }

    // API: store a new log (reader calls this)
    public function store(Request $request)
    {
        $data = $request->validate([
            'nokartu' => 'required|string',
            'siswa_id' => 'nullable|exists:siswas,id',
            'source' => 'nullable|string',
            'meta' => 'nullable|array',
        ]);

        $log = rfid_logs::create([
            'nokartu' => $data['nokartu'],
            'siswa_id' => $data['siswa_id'] ?? null,
            'source' => $data['source'] ?? 'reader',
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => $data['meta'] ?? null,
        ]);

        return response()->json(['ok' => true, 'log_id' => $log->id], 201);
    }

    // API: return latest nokartu (optional for polling)
    public function current()
    {
        $last = rfid_logs::latest()->first();
        return response()->json([
            'nokartu' => $last->nokartu ?? null,
            'log_id' => $last->id ?? null,
            'created_at' => optional($last)->created_at,
        ]);
    }

    // Export CSV (simple)
    public function exportCsv(Request $request)
    {
        $q = rfid_logs::with('siswa')->latest();

        if ($request->filled('from')) $q->whereDate('created_at', '>=', $request->from);
        if ($request->filled('to')) $q->whereDate('created_at', '<=', $request->to);

        $rows = $q->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="rfid_logs_'.now()->format('Ymd_His').'.csv"',
        ];

        $callback = function() use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id','nokartu','siswa_id','siswa_nama','source','ip','user_agent','meta','created_at']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->id,
                    $r->nokartu,
                    $r->siswa_id,
                    optional($r->siswa)->nama,
                    $r->source,
                    $r->ip,
                    $r->user_agent,
                    json_encode($r->meta),
                    $r->created_at,
                ]);
            }
            fclose($out);
        };

        return Response::stream($callback, 200, $headers);
    }
}
