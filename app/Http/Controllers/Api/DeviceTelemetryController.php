<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GaitSession;
use App\Models\Telemetry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DeviceTelemetryController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $device = $request->attributes->get('device');

        if (!$device) {
            return response()->json([
                'message' => 'Device authentication failed.',
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'session_id' => ['required', 'integer', 'exists:gait_sessions,id'],
            'recorded_at' => ['required', 'date'],

            'fsr_heel' => ['nullable', 'numeric', 'min:0'],
            'fsr_toe' => ['nullable', 'numeric', 'min:0'],
            'fsr_met1' => ['nullable', 'numeric', 'min:0'],
            'fsr_met5' => ['nullable', 'numeric', 'min:0'],

            'ax' => ['nullable', 'numeric'],
            'ay' => ['nullable', 'numeric'],
            'az' => ['nullable', 'numeric'],

            'gx' => ['nullable', 'numeric'],
            'gy' => ['nullable', 'numeric'],
            'gz' => ['nullable', 'numeric'],

            'hr' => ['nullable', 'integer', 'between:1,255'],
            'skin_temp_c' => ['nullable', 'numeric', 'between:0,100'],
            'battery_pct' => ['nullable', 'integer', 'between:0,100'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Invalid telemetry data.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $session = GaitSession::findOrFail($request->session_id);

        if (!in_array($device->id, [
            $session->left_device_id,
            $session->right_device_id,
        ])) {
            return response()->json([
                'message' => 'This device is not assigned to the gait session.',
            ], 403);
        }

        $data = $validator->validated();

        unset($data['session_id']);

        $data['device_id'] = $device->id;

        $telemetry = Telemetry::create([
            ...$data,
            'session_id' => $session->id,
        ]);

        if (isset($data['battery_pct'])) {
            $device->update([
                'battery_pct' => $data['battery_pct'],
                'last_seen_at' => now(),
            ]);
        } else {
            $device->update([
                'last_seen_at' => now(),
            ]);
        }

        return response()->json([
            'message' => 'Telemetry received successfully.',
            'telemetry_id' => $telemetry->id,
            'device_serial' => $device->serial,
            'recorded_at' => $telemetry->recorded_at,
        ], 201);
    }
}