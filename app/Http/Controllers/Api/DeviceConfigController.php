<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceConfigController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $device = $request->attributes->get('device');

        return response()->json([
            'message' => 'Device configuration retrieved successfully.',
            'device' => [
                'serial' => $device->serial,
                'side' => $device->side,
                'firmware_version' => $device->firmware_version,
            ],
            'configuration' => (object) [],
            'server_time' => now()->toIso8601String(),
        ]);
    }
}