<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\GaitEvent;
use App\Models\GaitSession;
use App\Models\GpsPoint;
use App\Models\Telemetry;
use Illuminate\Http\Request;

class DeviceIngestController extends Controller
{
    private function device(Request $request): Device
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');
        abort_unless($device instanceof Device, 401, 'Device not authenticated.');
        return $device;
    }

    /** Active gait session for the device's assigned customer (excluding gps-only sessions). */
    private function activeSessionFor(Device $device): ?GaitSession
    {
        if (!$device->patient_id) return null;

        return GaitSession::where('patient_id', $device->patient_id)
            ->whereNull('ended_at')
            ->where('type', '!=', 'gps_tracking')
            ->latest('started_at')
            ->first();
    }

    /** Active GPS tracking session for the device's assigned customer. */
    private function activeGpsSessionFor(Device $device): ?GaitSession
    {
        if (!$device->patient_id) return null;

        return GaitSession::where('patient_id', $device->patient_id)
            ->whereNull('ended_at')
            ->where('type', 'gps_tracking')
            ->latest('started_at')
            ->first();
    }

    /** POST /api/devices/telemetry */
    public function telemetry(Request $request)
    {
        $device = $this->device($request);

        $validated = $request->validate([
            'fsr_heel' => ['nullable', 'numeric'],
            'fsr_toe' => ['nullable', 'numeric'],
            'fsr_met1' => ['nullable', 'numeric'],
            'fsr_met5' => ['nullable', 'numeric'],
            'ax' => ['nullable', 'numeric'],
            'ay' => ['nullable', 'numeric'],
            'az' => ['nullable', 'numeric'],
            'gx' => ['nullable', 'numeric'],
            'gy' => ['nullable', 'numeric'],
            'gz' => ['nullable', 'numeric'],
            'hr' => ['nullable', 'integer', 'min:0', 'max:300'],
            'skin_temp_c' => ['nullable', 'numeric'],
            'skin_temp_left_c' => ['nullable', 'numeric'],
            'skin_temp_right_c' => ['nullable', 'numeric'],
            'battery_pct' => ['nullable', 'integer', 'min:0', 'max:100'],
            'recorded_at' => ['nullable', 'date'],
        ]);

        $session = $this->activeSessionFor($device);

        if (!$session) {
            return response()->json([
                'message' => 'No active gait session for this device customer.',
            ], 422);
        }

        $telemetry = Telemetry::create([
            ...$validated,
            'session_id' => $session->id,
            'device_id' => $device->id,
            'recorded_at' => $validated['recorded_at'] ?? now(),
        ]);

        $device->markSeen($validated['battery_pct'] ?? null);

        return response()->json([
            'message' => 'Telemetry stored.',
            'telemetry_id' => $telemetry->id,
        ], 201);
    }

    /** POST /api/devices/event */
    public function event(Request $request)
    {
        $device = $this->device($request);

        $validated = $request->validate([
            'type' => ['required', 'string', 'max:64'],
            'started_at' => ['nullable', 'date'],
            'duration_ms' => ['nullable', 'integer', 'min:0'],
            'payload' => ['nullable', 'array'],
        ]);

        $session = $this->activeSessionFor($device);

        if (!$session) {
            return response()->json([
                'message' => 'No active gait session for this device customer.',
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

        return response()->json([
            'message' => 'Event stored.',
            'event_id' => $event->id,
        ], 201);
    }

    /** POST /api/devices/gps */
    public function gps(Request $request)
    {
        $device = $this->device($request);

        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'speed_mps' => ['nullable', 'numeric', 'min:0'],
            'hdop' => ['nullable', 'numeric', 'min:0'],
            'recorded_at' => ['nullable', 'date'],
        ]);

        $session = $this->activeGpsSessionFor($device);

        if (!$session) {
            return response()->json([
                'message' => 'No active GPS tracking session for this device customer.',
            ], 422);
        }

        $point = GpsPoint::create([
            'session_id' => $session->id,
            'lat' => $validated['lat'],
            'lng' => $validated['lng'],
            'speed_mps' => $validated['speed_mps'] ?? null,
            'hdop' => $validated['hdop'] ?? null,
            'recorded_at' => $validated['recorded_at'] ?? now(),
        ]);

        $device->markSeen();

        return response()->json([
            'message' => 'GPS point stored.',
            'point_id' => $point->id,
        ], 201);
    }

    /** POST /api/devices/heartbeat */
    public function heartbeat(Request $request)
    {
        $device = $this->device($request);

        $validated = $request->validate([
            'battery_pct' => ['nullable', 'integer', 'min:0', 'max:100'],
            'firmware_version' => ['nullable', 'string', 'max:255'],
        ]);

        $device->markSeen(
            $validated['battery_pct'] ?? null,
            $validated['firmware_version'] ?? null
        );

        return response()->json([
            'message' => 'Heartbeat received.',
            'last_seen_at' => $device->fresh()->last_seen_at,
        ]);
    }
}