<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Device;
use App\Models\GaitSession;
use Inertia\Inertia;

class GpsTrackerController extends Controller
{
    public function index()
    {
        $patients = Patient::orderBy('name')
            ->get()
            ->map(function ($patient) {
                return [
                    'id' => $patient->id,
                    'name' => $patient->name,
                    'code' => $patient->code,
                    'has_consent' => $patient->hasCurrentConsent(),
                ];
            });

        $devices = Device::orderBy('serial')
            ->get()
            ->map(function ($device) {
                return [
                    'id' => $device->id,
                    'serial' => $device->serial,
                    'side' => $device->side,
                    'patient_id' => $device->patient_id,
                ];
            });

        // Find all unfinished GPS journeys.
        $activeSessions = GaitSession::with([
            'gpsPoints' => function ($query) {
                $query->orderBy('recorded_at');
            },
        ])
            ->where('type', 'gps_tracking')
            ->whereNull('ended_at')
            ->get()
            ->map(function ($session) {
                return [
                    'id' => $session->id,
                    'patient_id' => $session->patient_id,
                    'started_at' => $session->started_at,
                    'gps_points' => $session->gpsPoints->map(function ($point) {
                        return [
                            'lat' => $point->lat,
                            'lng' => $point->lng,
                            'speed' => $point->speed_mps ?? 0,
                            'time' => $point->recorded_at?->format('H:i:s'),
                        ];
                    })->values(),
                ];
            })
            ->values();

        // Demonstration coordinates around Addis Ababa.
        $route = [
            ['lat' => 9.0192, 'lng' => 38.7525, 'speed' => 0.8, 'time' => '05:00:00'],
            ['lat' => 9.0200, 'lng' => 38.7532, 'speed' => 1.2, 'time' => '05:00:10'],
            ['lat' => 9.0208, 'lng' => 38.7541, 'speed' => 1.5, 'time' => '05:00:20'],
            ['lat' => 9.0216, 'lng' => 38.7550, 'speed' => 1.3, 'time' => '05:00:30'],
            ['lat' => 9.0224, 'lng' => 38.7558, 'speed' => 1.6, 'time' => '05:00:40'],
        ];

        return Inertia::render('GpsTracker/Index', [
            'patients' => $patients,
            'devices' => $devices,
            'routePoints' => $route,
            'activeSessions' => $activeSessions,
            'tracking' => $activeSessions->isNotEmpty(),
            'deviceName' => 'BioStep Smart Shoe',
            'battery' => 92,
            'accuracy' => 4.5,
        ]);
    }
}
