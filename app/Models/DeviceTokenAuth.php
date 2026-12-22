<?php

namespace App\Http\Middleware;

use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DeviceTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->header('Authorization', '');
        $token = null;

        if (str_starts_with($header, 'Bearer ')) {
            $token = trim(substr($header, 7));
        }

        if (!$token) {
            return response()->json([
                'message' => 'Device token missing.',
            ], 401);
        }

        $device = Device::findByPlainToken($token);

        if (!$device) {
            return response()->json([
                'message' => 'Invalid or revoked device token.',
            ], 401);
        }

        // Attach device to request so controllers can access it
        $request->attributes->set('device', $device);

        return $next($request);
    }
}