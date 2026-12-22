<?php

namespace App\Http\Middleware;

use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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

        // Since tokens are stored with Hash::make (bcrypt), we can't lookup by hash directly.
        // Iterate devices with a token_hash and use Hash::check to verify.
        $device = Device::query()
            ->whereNotNull('token_hash')
            ->get()
            ->first(function (Device $candidate) use ($plainToken) {
                return Hash::check($plainToken, $candidate->token_hash);
            });

        if (! $device) {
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