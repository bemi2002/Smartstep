<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\GaitSession;
use App\Models\Telemetry;
use App\Services\AlertService;
use Illuminate\Http\Request;

class DeviceTelemetryController extends Controller
{
    public function store(Request $request)
    {
        /** @var Device|null $device */
        $device = $request->attributes->get('device');

        if (!$device instanceof Device) {
            return response()->json(['message' => 'Device not authenticated.'], 401);
        }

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

        $telemetry = Telemetry::create([
            ...$validated,
            'session_id' => $session->id,
            'device_id' => $device->id,
            'recorded_at' => $validated['recorded_at'] ?? now(),
        ]);

        $device->markSeen($validated['battery_pct'] ?? null);

        AlertService::checkTelemetry($telemetry);

        return response()->json([
            'message' => 'Telemetry stored.',
            'telemetry_id' => $telemetry->id,
            'session_id' => $session->id,
        ], 201);
    }
}