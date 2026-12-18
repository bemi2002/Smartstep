<?php

namespace App\Http\Middleware;

use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainToken = $this->extractToken($request);

        if ($plainToken === null || $plainToken === '') {
            return response()->json([
                'message' => 'Device token is missing.',
            ], 401);
        }

        $device = Device::query()
            ->where('token_hash', Device::hashToken($plainToken))
            ->first();

        if (! $device || ! $device->verifyToken($plainToken)) {
            return response()->json([
                'message' => 'Invalid or revoked device token.',
            ], 401);
        }

        $request->attributes->set('device', $device);
        $request->setUserResolver(static fn () => $device);

        return $next($request);
    }

    private function extractToken(Request $request): ?string
    {
        $token = $request->bearerToken();

        if (! is_string($token) || trim($token) === '') {
            $header = $request->header('X-Device-Token');
            $token = is_string($header) ? $header : null;
        }

        if (! is_string($token)) {
            return null;
        }

        $token = trim($token);

        return $token !== '' ? $token : null;
    }
}
