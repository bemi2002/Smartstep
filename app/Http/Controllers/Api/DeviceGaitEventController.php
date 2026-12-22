<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\GaitEvent;
use App\Models\GaitSession;
use App\Services\AlertService;
use Illuminate\Http\Request;

class DeviceGaitEventController extends Controller
{
    public function store(Request $request)
    {
        /** @var Device|null $device */
        $device = $request->attributes->get('device');

        if (!$device instanceof Device) {
            return response()->json(['message' => 'Device not authenticated.'], 401);
        }

        $validated = $request->validate([
            'type' => ['required', 'string', 'max:64'],
            'started_at' => ['nullable', 'date'],
            'duration_ms' => ['nullable', 'integer', 'min:0'],
            'payload' => ['nullable', 'array'],
        ]);

        if (!$device->patient_id) {
            return response()->json([
                'message' => 'This device is not assigned to a customer.',
            ], 422);
        }

        $session = GaitSession::where('patient_id', $device->patient_id)
            ->whereNull('ended_at')
            ->where('type', '!=', 'gps_tracking')
            ->latest('started_at')
            ->first();

        if (!$session) {
            return response()->json([
                'message' => 'No active gait session for this customer.',
            ], 422);
        }

        $event = GaitEvent::create([
            'session_id' => $session->id,
            'device_id' => $device->id,
            'type' => $validated['type'],
            'started_at' => $validated['started_at'] ?? now(),
            'duration_ms' => $validated['duration_ms'] ?? null,
            'payload' => $validated['payload'] ?? null,
        ]);

        $device->markSeen();

        AlertService::checkGaitEvent($event);

        return response()->json([
            'message' => 'Gait event stored.',
            'event_id' => $event->id,
            'session_id' => $session->id,
        ], 201);
    }
}