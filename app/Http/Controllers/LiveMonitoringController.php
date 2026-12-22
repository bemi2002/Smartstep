<?php

namespace App\Http\Controllers;

use App\Models\GaitEvent;
use App\Models\GaitSession;
use App\Models\Telemetry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LiveMonitoringController extends Controller
{
    public function index()
    {
        $activeSessions = GaitSession::with([
            'patient',
            'leftDevice',
            'rightDevice',
        ])
            ->whereNull('ended_at')
            ->where('type', '!=', 'gps_tracking')
            ->latest()
            ->get();

        return Inertia::render('LiveMonitoring/Index', [
            'activeSessions' => $activeSessions,
        ]);
    }

    public function show(GaitSession $gaitSession)
    {
        $gaitSession->load([
            'patient',
            'leftDevice',
            'rightDevice',
        ]);

        $latestTelemetry = Telemetry::where('session_id', $gaitSession->id)
            ->latest('recorded_at')
            ->first();

        $gaitEvents = $gaitSession->events()
            ->latest('started_at')
            ->take(20)
            ->get();

        $devices = array_values(array_filter([
            $gaitSession->leftDevice,
            $gaitSession->rightDevice,
        ]));

        return Inertia::render('LiveMonitoring/Show', [
            'session' => $gaitSession,
            'latestTelemetry' => $latestTelemetry,
            'gaitEvents' => $gaitEvents,
            'devices' => $devices,
        ]);
    }

    /**
     * Polling endpoint: GET /live-monitoring/{gaitSession}/latest
     */
    public function latest(Request $request, GaitSession $gaitSession): JsonResponse
    {
        $latestTelemetry = Telemetry::where('session_id', $gaitSession->id)
            ->latest('recorded_at')
            ->first();

        $events = GaitEvent::where('session_id', $gaitSession->id)
            ->latest('started_at')
            ->take(20)
            ->get();

        $devices = array_values(array_filter([
            $gaitSession->leftDevice,
            $gaitSession->rightDevice,
        ]));

        $deviceInfo = array_map(fn ($d) => [
            'id' => $d->id,
            'serial' => $d->serial,
            'side' => $d->side,
            'battery_pct' => $d->battery_pct,
            'last_seen_at' => $d->last_seen_at,
            'online' => $d->last_seen_at && $d->last_seen_at->gt(now()->subMinutes(10)),
        ], $devices);

        return response()->json([
            'session_ended_at' => $gaitSession->ended_at,
            'latest_telemetry' => $latestTelemetry,
            'events' => $events,
            'devices' => $deviceInfo,
        ]);
    }
}