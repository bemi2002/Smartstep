<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\GaitEvent;
use App\Models\GaitSession;
use App\Models\Patient;
use App\Models\Telemetry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;

class DeviceController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $devices = Device::with('patient')
            ->when($search, function ($query) use ($search) {
                $query->where('serial', 'like', "%{$search}%");
            })
            ->orderBy('serial')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Devices/Index', [
            'devices' => $devices,
            'filters' => ['search' => $search],
            'patients' => Patient::orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    public function create()
    {
        return Inertia::render('Devices/Create', [
            'patients' => Patient::orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'serial' => ['required', 'string', 'max:255', 'unique:devices,serial'],
            'side' => ['required', 'in:L,R'],
            'firmware_version' => ['nullable', 'string', 'max:255'],
            'battery_pct' => ['nullable', 'integer', 'min:0', 'max:100'],
            'last_seen_at' => ['nullable', 'date'],
            'patient_id' => ['nullable', 'exists:patients,id'],
        ]);

        $plainToken = Str::random(60);

        $device = Device::create([
            ...$validated,
            'token_hash' => Hash::make($plainToken),
        ]);

        return redirect()
            ->route('devices.show', $device->id)
            ->with('success', 'Device registered successfully.')
            ->with('deviceToken', $plainToken);
    }

    public function show(Device $device)
    {
        $device->load('patient');

        $sessionIds = [];

        if ($device->patient_id) {
            $sessionIds = GaitSession::where('patient_id', $device->patient_id)
                ->pluck('id')
                ->all();
        }

        $recentTelemetry = Telemetry::where('device_id', $device->id)
            ->when(count($sessionIds) > 0, fn ($q) => $q->whereIn('session_id', $sessionIds))
            ->latest('recorded_at')
            ->limit(5)
            ->get();

        $recentEvents = GaitEvent::where('device_id', $device->id)
            ->when(count($sessionIds) > 0, fn ($q) => $q->whereIn('session_id', $sessionIds))
            ->latest('started_at')
            ->limit(5)
            ->get();

        return Inertia::render('Devices/Show', [
            'device' => $device,
            'deviceToken' => session('deviceToken'),
            'recentTelemetry' => $recentTelemetry,
            'recentEvents' => $recentEvents,
        ]);
    }

    public function edit(Device $device)
    {
        return Inertia::render('Devices/Edit', [
            'device' => $device,
            'patients' => Patient::orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    public function update(Request $request, Device $device)
    {
        $validated = $request->validate([
            'serial' => ['required', 'string', 'max:255', 'unique:devices,serial,' . $device->id],
            'side' => ['required', 'in:L,R'],
            'firmware_version' => ['nullable', 'string', 'max:255'],
            'battery_pct' => ['nullable', 'integer', 'min:0', 'max:100'],
            'last_seen_at' => ['nullable', 'date'],
            'patient_id' => ['nullable', 'exists:patients,id'],
        ]);

        $device->update($validated);

        return redirect()
            ->route('devices.index')
            ->with('success', 'Device updated successfully.');
    }

    public function destroy(Device $device)
    {
        $device->delete();

        return redirect()
            ->route('devices.index')
            ->with('success', 'Device deleted successfully.');
    }

    public function regenerateToken(Device $device)
    {
        $plainToken = Str::random(60);

        $device->update([
            'token_hash' => Hash::make($plainToken),
        ]);

        return redirect()
            ->route('devices.show', $device->id)
            ->with('success', 'Device token regenerated successfully.')
            ->with('deviceToken', $plainToken);
    }

    public function revokeToken(Device $device)
    {
        $device->update([
            'token_hash' => null,
        ]);

        return redirect()
            ->route('devices.show', $device->id)
            ->with('success', 'Device token revoked successfully.');
    }
}