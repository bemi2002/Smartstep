<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceHeartbeatController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'battery_pct' => ['sometimes', 'nullable', 'numeric', 'integer', 'between:0,100'],
            'firmware_version' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);

        $device = $request->attributes->get('device');

        $updates = [
            'last_seen_at' => now(),
        ];

        if (array_key_exists('battery_pct', $validated) && $validated['battery_pct'] !== null) {
            $updates['battery_pct'] = (int) $validated['battery_pct'];
        }

        if (array_key_exists('firmware_version', $validated) && $validated['firmware_version'] !== null) {
            $updates['firmware_version'] = $validated['firmware_version'];
        }

        $device->forceFill($updates)->save();
        $device->refresh();

        return response()->json([
            'message' => 'Heartbeat received.',
            'device' => [
                'serial' => $device->serial,
                'connection_status' => $this->connectionStatus($device->last_seen_at),
                'battery_pct' => $device->battery_pct,
                'firmware_version' => $device->firmware_version,
                'last_communication_at' => $device->last_seen_at?->toIso8601String(),
            ],
        ]);
    }

    private function connectionStatus($lastSeenAt): string
    {
        if (! $lastSeenAt) {
            return 'offline';
        }

        $minutes = now()->diffInMinutes($lastSeenAt);

        if ($minutes <= 10) {
            return 'online';
        }

        if ($minutes <= 60 * 24) {
            return 'recently_seen';
        }

        return 'offline';
    }
}
