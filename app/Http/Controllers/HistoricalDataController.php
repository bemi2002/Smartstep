<?php

namespace App\Http\Controllers;

use App\Models\GaitSession;
use Illuminate\Http\Request;
use Inertia\Inertia;

class HistoricalDataController extends Controller
{
    public function index(Request $request)
    {
        $sessions = GaitSession::with(['patient', 'leftDevice', 'rightDevice'])
            ->withCount(['telemetry', 'events'])
            ->latest('started_at')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('HistoricalData/Index', [
            'sessions' => $sessions,
        ]);
    }

    public function show(GaitSession $gaitSession)
    {
        $gaitSession->load([
            'patient',
            'leftDevice',
            'rightDevice',
        ]);

        $telemetry = $gaitSession->telemetry()
            ->orderBy('recorded_at')
            ->get();

        $events = $gaitSession->events()
            ->orderBy('started_at')
            ->get();

        return Inertia::render('HistoricalData/Show', [
            'session' => $gaitSession,
            'telemetry' => $telemetry,
            'events' => $events,
        ]);
    }
}
