<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DeviceController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorizeDevice($request, 'view devices');

        $query = Device::query()
            ->select(['id', 'serial', 'side', 'firmware_version', 'battery_pct', 'last_seen_at', 'created_at', 'updated_at'])
            ->orderByDesc('created_at');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where('serial', 'like', "%{$search}%");
        }

        return Inertia::render('Devices/Index', [
            'devices' => $query->paginate(10)->withQueryString(),
            'filters' => [
                'search' => $request->string('search')->toString(),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorizeDevice($request, 'create devices');

        return Inertia::render('Devices/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeDevice($request, 'create devices');

        $validated = $this->validateDevice($request);
        $plainToken = $this->generatePlainToken();

        $device = Device::create([
            ...$validated,
            'token_hash' => Device::hashToken($plainToken),
        ]);

        return Redirect::route('devices.show', $device)->with([
            'success' => 'Device registered successfully. Copy the device token now; it will not be shown again.',
            'device_token' => $plainToken,
        ]);
    }

    public function show(Request $request, Device $device): Response
    {
        $this->authorizeDevice($request, 'view devices');

        return Inertia::render('Devices/Show', [
            'device' => $device->only([
                'id', 'serial', 'side', 'firmware_version', 'battery_pct', 'last_seen_at', 'created_at', 'updated_at',
            ]),
            'deviceToken' => $request->session()->get('device_token'),
        ]);
    }

    public function edit(Request $request, Device $device): Response
    {
        $this->authorizeDevice($request, 'edit devices');

        return Inertia::render('Devices/Edit', [
            'device' => $device->only([
                'id', 'serial', 'side', 'firmware_version', 'battery_pct', 'last_seen_at', 'created_at', 'updated_at',
            ]),
        ]);
    }

    public function update(Request $request, Device $device): RedirectResponse
    {
        $this->authorizeDevice($request, 'edit devices');

        $validated = $this->validateDevice($request, $device);

        $device->update($validated);

        return Redirect::route('devices.show', $device)->with('success', 'Device updated successfully.');
    }

    public function destroy(Request $request, Device $device): RedirectResponse
    {
        $this->authorizeDevice($request, 'delete devices');

        if ($this->hasDependentGaitSessions($device)) {
            return Redirect::back()->with('error', 'This device cannot be deleted because gait session records are linked to it.');
        }

        try {
            $device->delete();
        } catch (QueryException) {
            return Redirect::back()->with('error', 'This device cannot be deleted because related records exist.');
        }

        return Redirect::route('devices.index')->with('success', 'Device deleted successfully.');
    }

    public function regenerateToken(Request $request, Device $device): RedirectResponse
    {
        $this->authorizeDevice($request, 'edit devices');

        $plainToken = $this->generatePlainToken();
        $device->forceFill([
            'token_hash' => Device::hashToken($plainToken),
        ])->save();

        return Redirect::route('devices.show', $device)->with([
            'success' => 'Device token regenerated. Copy the new token now; it will not be shown again.',
            'device_token' => $plainToken,
        ]);
    }

    public function revokeToken(Request $request, Device $device): RedirectResponse
    {
        $this->authorizeDevice($request, 'edit devices');

        $device->revokeToken();

        return Redirect::route('devices.show', $device)->with('success', 'Device token revoked. The device can no longer authenticate until a new token is generated.');
    }

    private function validateDevice(Request $request, ?Device $device = null): array
    {
        return $request->validate([
            'serial' => [
                'required',
                'string',
                'max:255',
                Rule::unique('devices', 'serial')->ignore($device?->id),
            ],
            'side' => ['required', 'string', Rule::in(['L', 'R'])],
            'firmware_version' => ['nullable', 'string', 'max:100'],
            'battery_pct' => ['nullable', 'integer', 'min:0', 'max:100'],
            'last_seen_at' => ['nullable', 'date'],
        ]);
    }

    private function authorizeDevice(Request $request, string $permission): void
    {
        $user = $request->user();
        abort_unless($user && $user->hasRole('admin'), 403);
        abort_unless($user->can($permission), 403);
    }

    private function generatePlainToken(): string
    {
        return Str::random(64);
    }

    private function hasDependentGaitSessions(Device $device): bool
    {
        foreach (['gaitSessions', 'gait_sessions'] as $relation) {
            if (! method_exists($device, $relation)) {
                continue;
            }

            try {
                $relationObj = $device->{$relation}();
            } catch (\Throwable) {
                // Related model/table may not exist yet; no dependent records to block on.
                continue;
            }

            if (method_exists($relationObj, 'exists') && $relationObj->exists()) {
                return true;
            }
        }

        return false;
    }
}
