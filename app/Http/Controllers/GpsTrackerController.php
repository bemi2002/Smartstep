<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\GaitSession;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class GpsTrackerController extends Controller
{
    public function index()
    {
        $patients = Patient::orderBy('name')
            ->get()
            ->map(function ($patient) {
                return [
                    'id' => $patient->id,
                    'name' => $patient->name,
                    'code' => $patient->code,
                    'has_consent' => $patient->hasCurrentConsent(),
                ];
            });

        $devices = Device::orderBy('serial')
            ->get()
            ->map(function ($device) {
                return [
                    'id' => $device->id,
                    'serial' => $device->serial,
                    'side' => $device->side,
                    'patient_id' => $device->patient_id,
                    'last_seen_at' => $device->last_seen_at,
                ];
            });

        // Active GPS tracking sessions with their real points
        $activeSessions = GaitSession::with([
            'patient:id,name,code',
            'gpsPoints' => function ($query) {
                $query->orderBy('recorded_at');
            },
        ])
            ->where('type', 'gps_tracking')
            ->whereNull('ended_at')
            ->latest('started_at')
            ->get()
            ->map(function ($session) {
                $lastPoint = $session->gpsPoints->last();

                return [
                    'id' => $session->id,
                    'patient_id' => $session->patient_id,
                    'patient_name' => $session->patient?->name,
                    'patient_code' => $session->patient?->code,
                    'started_at' => $session->started_at,
                    'last_gps_at' => $lastPoint?->recorded_at,
                    'gps_points' => $session->gpsPoints->map(function ($point) {
                        return [
                            'lat' => (float) $point->lat,
                            'lng' => (float) $point->lng,
                            'speed' => $point->speed_mps ?? 0,
                            'hdop' => $point->hdop,
                            'recorded_at' => $point->recorded_at,
                            'time' => $point->recorded_at?->format('H:i:s'),
                        ];
                    })->values(),
                ];
            })
            ->values();

        return Inertia::render('GpsTracker/Index', [
            'patients' => $patients,
            'devices' => $devices,
            'activeSessions' => $activeSessions,
            'tracking' => $activeSessions->isNotEmpty(),
        ]);
    }

    /**
     * Polling endpoint for real-time GPS points.
     * GET /gps-tracker/latest?session_id=...
     */
    public function latest(Request $request): JsonResponse
    {
        $sessionId = $request->integer('session_id');

        $query = GaitSession::with([
            'patient:id,name,code',
            'gpsPoints' => function ($q) {
                $q->orderBy('recorded_at');
            },
        ])
            ->where('type', 'gps_tracking')
            ->whereNull('ended_at');

        if ($sessionId) {
            $query->where('id', $sessionId);
        } else {
            $query->latest('started_at');
        }

        $session = $query->first();

        if (!$session) {
            return response()->json([
                'active' => false,
                'session' => null,
                'last_gps_at' => null,
                'points' => [],
            ]);
        }

        $lastPoint = $session->gpsPoints->last();

        return response()->json([
            'active' => true,
            'session' => [
                'id' => $session->id,
                'patient_id' => $session->patient_id,
                'patient_name' => $session->patient?->name,
                'patient_code' => $session->patient?->code,
                'started_at' => $session->started_at,
            ],
            'last_gps_at' => $lastPoint?->recorded_at,
            'points' => $session->gpsPoints->map(function ($p) {
                return [
                    'lat' => (float) $p->lat,
                    'lng' => (float) $p->lng,
                    'speed' => $p->speed_mps ?? 0,
                    'hdop' => $p->hdop,
                    'recorded_at' => $p->recorded_at,
                    'time' => $p->recorded_at?->format('H:i:s'),
                ];
            })->values(),
        ]);
    }
}