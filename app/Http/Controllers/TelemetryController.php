<?php

namespace App\Http\Controllers;

use App\Models\GaitSession;
use Illuminate\Http\Request;

class TelemetryController extends Controller
{
    public function store(Request $request, GaitSession $gaitSession)
    {
        if ($gaitSession->ended_at !== null) {
            return response()->json([
                'message' => 'Cannot add telemetry to a completed gait session.',
            ], 422);
        }

        $validated = $request->validate([
            'recorded_at' => ['nullable', 'date'],
            'fsr_heel' => ['required', 'numeric', 'min:0'],
            'fsr_toe' => ['required', 'numeric', 'min:0'],
            'fsr_met1' => ['required', 'numeric', 'min:0'],
            'fsr_met5' => ['required', 'numeric', 'min:0'],
            'ax' => ['nullable', 'numeric'],
            'ay' => ['nullable', 'numeric'],
            'az' => ['nullable', 'numeric'],
            'gx' => ['nullable', 'numeric'],
            'gy' => ['nullable', 'numeric'],
            'gz' => ['nullable', 'numeric'],
            'hr' => ['nullable', 'integer', 'min:0', 'max:250'],
            'skin_temp_c' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'battery_pct' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $validated['recorded_at'] = $validated['recorded_at'] ?? now();

        // Device is optional during software simulation.
        $validated['device_id'] = $gaitSession->left_device_id
            ?? $gaitSession->right_device_id;

        $telemetry = $gaitSession->telemetry()->create($validated);

        // Create a low-battery alert when battery reaches 20% or below.
        if (
            isset($validated['battery_pct']) &&
            $validated['battery_pct'] <= 20
        ) {
            $existingAlert = $gaitSession->alerts()
                ->where('type', 'low_battery')
                ->whereNull('acknowledged_at')
                ->exists();

            if (!$existingAlert) {
                $gaitSession->alerts()->create([
                    'type' => 'low_battery',
                    'severity' => $validated['battery_pct'] <= 10
                        ? 'critical'
                        : 'warning',
                    'message' => 'Smart shoe battery is low (' .
                        $validated['battery_pct'] . '%). Please recharge the device.',
                ]);
            }
        }

        return response()->json([
            'message' => 'Telemetry saved successfully.',
            'telemetry' => $telemetry,
        ], 201);
    }
}
