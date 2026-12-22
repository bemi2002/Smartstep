<?php

namespace App\Http\Controllers;

use App\Models\GaitSession;
use App\Models\Patient;
use App\Models\Device;
use Illuminate\Http\Request;
use Inertia\Inertia;

class GaitSessionController extends Controller
{
    public function index()
    {
        $sessions = GaitSession::with([
            'patient',
            'leftDevice',
            'rightDevice',
        ])->latest()->get();

        return Inertia::render('GaitSessions/Index', [
            'sessions' => $sessions,
        ]);
    }

    public function create()
    {
        return Inertia::render('GaitSessions/Create', [
            'patients' => Patient::orderBy('name')->get(),
            'devices' => Device::orderBy('serial')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'left_device_id' => ['nullable', 'exists:devices,id'],
            'right_device_id' => ['nullable', 'exists:devices,id'],
            'type' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $validated['started_at'] = now();

        GaitSession::create($validated);

        return redirect()
            ->route('gait-sessions.index')
            ->with('success', 'Gait session started successfully.');
    }

    public function show(GaitSession $gaitSession)
    {
        $gaitSession->load([
            'patient',
            'leftDevice',
            'rightDevice',
            'telemetry',
            'events',
            'gpsPoints',
            'alerts',
        ]);

        return Inertia::render('GaitSessions/Show', [
            'session' => $gaitSession,
        ]);
    }

    public function edit(GaitSession $gaitSession)
    {
        $gaitSession->load([
            'patient',
            'leftDevice',
            'rightDevice',
        ]);

        return Inertia::render('GaitSessions/Edit', [
            'session' => $gaitSession,
            'patients' => Patient::orderBy('name')->get(),
            'devices' => Device::orderBy('serial')->get(),
        ]);
    }

    public function update(Request $request, GaitSession $gaitSession)
    {
        $validated = $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'left_device_id' => ['nullable', 'exists:devices,id'],
            'right_device_id' => ['nullable', 'exists:devices,id'],
            'type' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $gaitSession->update($validated);

        return redirect()
            ->route('gait-sessions.show', $gaitSession)
            ->with('success', 'Gait session updated successfully.');
    }

    public function end(GaitSession $gaitSession)
    {
        if ($gaitSession->ended_at !== null) {
            return redirect()
                ->route('gait-sessions.show', $gaitSession)
                ->with('error', 'This gait session has already been completed.');
        }

        $gaitSession->update([
            'ended_at' => now(),
        ]);

        return redirect()
            ->route('gait-sessions.show', $gaitSession)
            ->with('success', 'Gait session completed successfully.');
    }

    public function restart(GaitSession $gaitSession)
    {
        if ($gaitSession->ended_at === null) {
            return redirect()
                ->route('gait-sessions.show', $gaitSession)
                ->with('error', 'This gait session is already active.');
        }

        $gaitSession->update([
            'ended_at' => null,
            'started_at' => now(),
        ]);

        return redirect()
            ->route('gait-sessions.show', $gaitSession)
            ->with('success', 'Gait session restarted successfully.');
    }

    public function destroy(GaitSession $gaitSession)
    {
        $gaitSession->delete();

        return redirect()
            ->route('gait-sessions.index')
            ->with('success', 'Gait session deleted successfully.');
    }
}