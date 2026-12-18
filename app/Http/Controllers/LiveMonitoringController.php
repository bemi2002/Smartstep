<?php

namespace App\Http\Controllers;

use App\Models\GaitSession;
use Inertia\Inertia;

class LiveMonitoringController extends Controller
{
    public function index()
    {
        $activeSessions = GaitSession::with([
            'patient',
            'leftDevice',
            'rightDevice',
        ])
            ->whereNull('ended_at')
            ->latest()
            ->get();

        return Inertia::render('LiveMonitoring/Index', [
            'activeSessions' => $activeSessions,
        ]);
    }

    public function show(GaitSession $gaitSession)
    {
        $gaitSession->load([
            'patient',
            'leftDevice',
            'rightDevice',
        ]);

        $gaitEvents = $gaitSession->events()
            ->latest('started_at')
            ->take(20)
            ->get();

        return Inertia::render('LiveMonitoring/Show', [
            'session' => $gaitSession,
            'gaitEvents' => $gaitEvents,
        ]);
    }
}
