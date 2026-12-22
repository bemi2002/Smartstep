<?php

use App\Http\Controllers\Api\DeviceHeartbeatController;
use App\Http\Controllers\Api\DeviceConfigController;
use App\Http\Controllers\Api\DeviceTelemetryController;
use App\Http\Controllers\Api\DeviceGaitEventController;
use App\Http\Controllers\Api\DeviceGpsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Device API (ESP32 -> Laravel)
|--------------------------------------------------------------------------
| All routes require Authorization: Bearer <device_token>
| The `auth.device` middleware resolves the token to a Device instance
| and stores it on $request->attributes->get('device').
*/

Route::middleware('auth.device')->get('/device/ping', function (Request $request) {
    $device = $request->attributes->get('device');

    return response()->json([
        'ok' => true,
        'device' => [
            'id' => $device->id,
            'serial' => $device->serial,
            'side' => $device->side,
        ],
    ]);
})->name('api.device.ping');

Route::middleware('auth.device')
    ->post('/v1/device/heartbeat', DeviceHeartbeatController::class)
    ->name('api.v1.device.heartbeat');

Route::middleware('auth.device')
    ->get('/v1/device/config', DeviceConfigController::class)
    ->name('api.v1.device.config');

Route::middleware('auth.device')
    ->post('/v1/device/telemetry', [DeviceTelemetryController::class, 'store'])
    ->name('api.v1.device.telemetry');

Route::middleware('auth.device')
    ->post('/v1/device/events', [DeviceGaitEventController::class, 'store'])
    ->name('api.v1.device.events');

/*
|--------------------------------------------------------------------------
| GPS Ingestion
|--------------------------------------------------------------------------
| The shoe sends its live GPS coordinates here during an active GPS session.
| Uses the same device token auth.
*/
Route::middleware('auth.device')
    ->post('/v1/device/gps', [DeviceGpsController::class, 'store'])
    ->name('api.v1.device.gps');