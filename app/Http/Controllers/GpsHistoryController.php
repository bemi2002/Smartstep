<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\GaitSession;
use App\Models\Patient;
use Illuminate\Http\Request;
use Inertia\Inertia;

class GpsHistoryController extends Controller
{
    /**
     * Display GPS journey history.
     */
    public function index()
    {
        $sessions = GaitSession::with([
            'patient:id,name,code',
            'leftDevice:id,serial',
            'rightDevice:id,serial',
        ])
            ->where('type', 'gps_tracking')
            ->withCount('gpsPoints')
            ->latest('started_at')
            ->get();

        return Inertia::render('GpsTracker/History', [
            'sessions' => $sessions,
        ]);
    }

    /**
     * Start a GPS tracking journey.
     */
    public function start(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'device_id' => ['nullable', 'exists:devices,id'],
        ]);

        $patient = Patient::findOrFail($validated['patient_id']);

        if (!$patient->hasCurrentConsent()) {
            return response()->json([
                'message' => 'Current patient consent is required before tracking.',
            ], 422);
        }

        $deviceId = $validated['device_id'] ?? null;

        if ($deviceId) {
            $device = Device::findOrFail($deviceId);

            if (
                $device->patient_id !== null &&
                $device->patient_id != $patient->id
            ) {
                return response()->json([
                    'message' => 'This device is assigned to another patient.',
                ], 422);
            }
        }

        $existingSession = GaitSession::where('patient_id', $patient->id)
            ->where('type', 'gps_tracking')
            ->whereNull('ended_at')
            ->exists();

        if ($existingSession) {
            return response()->json([
                'message' => 'This patient already has an active GPS journey.',
            ], 422);
        }

        $session = GaitSession::create([
            'patient_id' => $patient->id,
            'left_device_id' => $deviceId,
            'started_at' => now(),
            'type' => 'gps_tracking',
            'notes' => 'GPS tracking journey',
        ]);

        return response()->json([
            'message' => 'GPS journey started successfully.',
            'session_id' => $session->id,
        ]);
    }

    /**
     * Save a GPS coordinate.
     */
    public function storeLocation(Request $request, GaitSession $gaitSession)
    {
        if (
            $gaitSession->type !== 'gps_tracking' ||
            $gaitSession->ended_at !== null
        ) {
            return response()->json([
                'message' => 'This GPS journey is not active.',
            ], 422);
        }

        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'speed' => ['nullable', 'numeric', 'min:0'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
        ]);

        $point = $gaitSession->gpsPoints()->create([
            'recorded_at' => now(),
            'lat' => $validated['lat'],
            'lng' => $validated['lng'],
            'speed_mps' => $validated['speed'] ?? null,
            'hdop' => $validated['accuracy'] ?? null,
        ]);

        return response()->json([
            'message' => 'GPS location saved.',
            'point' => $point,
        ]);
    }

    /**
     * Stop a GPS tracking journey.
     */
    public function stop(GaitSession $gaitSession)
    {
        if ($gaitSession->type !== 'gps_tracking') {
            abort(404);
        }

        if ($gaitSession->ended_at === null) {
            $gaitSession->update([
                'ended_at' => now(),
            ]);
        }

        return response()->json([
            'message' => 'GPS journey completed successfully.',
            'session_id' => $gaitSession->id,
        ]);
    }

    /**
     * Display one journey and its GPS coordinates.
     */
    public function show(GaitSession $gaitSession)
    {
        abort_unless($gaitSession->type === 'gps_tracking', 404);

        $gaitSession->load([
            'patient:id,name,code',
            'gpsPoints' => fn ($query) => $query->orderBy('recorded_at'),
        ]);

        return Inertia::render('GpsTracker/ShowHistory', [
            'session' => $gaitSession,
        ]);
    }
}
