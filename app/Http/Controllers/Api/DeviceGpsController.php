<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\GaitSession;
use App\Models\GpsPoint;
use Illuminate\Http\Request;

class DeviceGpsController extends Controller
{
    public function store(Request $request)
    {
        /** @var Device|null $device */
        $device = $request->attributes->get('device');

        if (!$device instanceof Device) {
            return response()->json(['message' => 'Device not authenticated.'], 401);
        }

        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'speed_mps' => ['nullable', 'numeric', 'min:0'],
            'hdop' => ['nullable', 'numeric', 'min:0'],
            'recorded_at' => ['nullable', 'date'],
        ]);

        if (!$device->patient_id) {
            return response()->json([
                'message' => 'This device is not assigned to a customer.',
            ], 422);
        }

        $session = GaitSession::where('patient_id', $device->patient_id)
            ->where('type', 'gps_tracking')
            ->whereNull('ended_at')
            ->latest('started_at')
            ->first();

        if (!$session) {
            return response()->json([
                'message' => 'No active GPS tracking session for this customer.',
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

        // Mark device as recently seen
        $device->update(['last_seen_at' => now()]);

        return response()->json([
            'message' => 'GPS point stored.',
            'point_id' => $point->id,
            'session_id' => $session->id,
        ], 201);
    }
}