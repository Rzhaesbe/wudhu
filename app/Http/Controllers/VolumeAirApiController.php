<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\SensorData;
use App\Models\PrayerReport;
use Carbon\Carbon;

class VolumeAirApiController extends Controller
{
    public function compat(Request $request)
    {
        // Jika tidak ada 'action' dan method GET -> render dashboard
        $action = $request->query('action') ?? $request->input('action');
        if (!$action && $request->isMethod('get')) {
            return view('volumeair.dashboard');
        }

        switch ($action) {
            case 'health':
                return response()->json([
                    'status'    => 'success',
                    'api'       => 'volumeair',
                    'database'  => DB::connection()->getPdo() ? 'connected' : 'disconnected',
                    'time'      => now()->format('Y-m-d H:i:s'),
                ]);

            case 'add_data':
                $data = $request->validate([
                    'jarak_cm'        => 'nullable|numeric',
                    'flow_rate'       => 'nullable|numeric',
                    'status_kran'     => 'required|string|max:16',
                    'total_volume'    => 'nullable|numeric',
                    'session_volume'  => 'nullable|numeric',
                    'current_shalat'  => 'required|string|max:32',
                    'shalat_water'    => 'nullable|numeric',
                    'timestamp'       => 'nullable|string',
                ]);

                // Simpan waktu event jika ada, default: now()
                $eventTime = now();
                if (!empty($data['timestamp'])) {
                    try {
                        $eventTime = Carbon::parse($data['timestamp']);
                    } catch (\Throwable $e) {
                        // Jika parse gagal, biarkan now()
                    }
                }

                $row = SensorData::create([
                    'jarak_cm'       => $data['jarak_cm']        ?? null,
                    'flow_rate'      => $data['flow_rate']       ?? null,
                    'status_kran'    => $data['status_kran'],
                    'total_volume'   => $data['total_volume']    ?? null,
                    'session_volume' => $data['session_volume']  ?? null,
                    'current_shalat' => $data['current_shalat'],
                    'shalat_water'   => $data['shalat_water']    ?? null,
                    'event_time'     => $eventTime,
                    'device_ip'      => request()->ip(),
                ]);

                return response()->json([
                    'status'  => 'success',
                    'message' => 'Data added',
                    'id'      => $row->id,
                ]);

            case 'add_prayer_volume':
                $data = $request->validate([
                    'prayer_name'   => 'required|string|max:32',
                    'shalat_water'  => 'required|numeric',
                    'timestamp'     => 'nullable|string',
                ]);

                $eventTime = now();
                if (!empty($data['timestamp'])) {
                    try {
                        $eventTime = Carbon::parse($data['timestamp']);
                    } catch (\Throwable $e) {}
                }

                $row = PrayerReport::create([
                    'prayer_name'  => $data['prayer_name'],
                    'shalat_water' => $data['shalat_water'],
                    'event_time'   => $eventTime,
                    'device_ip'    => request()->ip(),
                ]);

                return response()->json([
                    'status'  => 'success',
                    'message' => 'Prayer volume added',
                    'id'      => $row->id,
                ]);

            case 'get_latest':
                $limit = (int)($request->query('limit', 10));
                $limit = max(1, min(200, $limit));

                $rows = SensorData::orderByDesc('id')
                    ->limit($limit)
                    ->get()
                    ->map(function ($r) {
                        return [
                            'id'              => $r->id,
                            'jarak_cm'        => (float)($r->jarak_cm ?? 0),
                            'flow_rate'       => (float)($r->flow_rate ?? 0),
                            'status_kran'     => (string)$r->status_kran,
                            'total_volume'    => (float)($r->total_volume ?? 0),
                            'session_volume'  => (float)($r->session_volume ?? 0),
                            'current_shalat'  => (string)$r->current_shalat,
                            'shalat_water'    => (float)($r->shalat_water ?? 0),
                            'timestamp'       => optional($r->event_time)->format('Y-m-d H:i:s'),
                            'created_at'      => optional($r->created_at)->format('Y-m-d H:i:s'),
                        ];
                    });

                return response()->json([
                    'status' => 'success',
                    'data'   => $rows,
                ]);

            case 'get_stats':
                $countAll     = SensorData::count();
                $last         = SensorData::orderByDesc('id')->first();
                $sumVolume    = (float) SensorData::sum('total_volume');
                $todayVolume  = (float) SensorData::whereDate('event_time', now()->toDateString())->sum('session_volume');

                // Rekap 7 hari terakhir dari prayer_reports
                $perPrayer = PrayerReport::where('event_time', '>=', now()->subDays(7))
                    ->select('prayer_name', DB::raw('SUM(shalat_water) as total_liter'))
                    ->groupBy('prayer_name')
                    ->orderBy('prayer_name')
                    ->get();

                return response()->json([
                    'status'       => 'success',
                    'all_records'  => $countAll,
                    'sum_total_volume_l' => round($sumVolume, 3),
                    'today_session_volume_l' => round($todayVolume, 3),
                    'last_record'  => $last ? [
                        'id'             => $last->id,
                        'status_kran'    => $last->status_kran,
                        'flow_rate'      => (float)($last->flow_rate ?? 0),
                        'jarak_cm'       => (float)($last->jarak_cm ?? 0),
                        'current_shalat' => $last->current_shalat,
                        'event_time'     => optional($last->event_time)->format('Y-m-d H:i:s'),
                    ] : null,
                    'per_prayer_7d' => $perPrayer,
                ]);

            default:
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Action tidak valid. Gunakan: health, add_data, add_prayer_volume, get_latest, get_stats'
                ], 400);
        }
    }
}
