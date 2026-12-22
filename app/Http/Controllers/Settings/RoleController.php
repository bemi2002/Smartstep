<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user() && $request->user()->hasRole('admin'), 403);
    }

    public function index(Request $request)
    {
        $this->ensureAdmin($request);

        // Always load the combined Settings page with both accordions
        return redirect()->route('settings.users.index');
    }

    public function store(Request $request)
    {
        $this->ensureAdmin($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $role = Role::create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);

        return redirect()
            ->route('settings.users.index')
            ->with('success', 'Role created successfully.');
    }

    public function update(Request $request, Role $role)
    {
        $this->ensureAdmin($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name,' . $role->id],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        if ($role->name === 'admin' && $validated['name'] !== 'admin') {
            return back()->with('error', 'The admin role name cannot be changed.');
        }

        $role->update(['name' => $validated['name']]);
        $role->syncPermissions($validated['permissions'] ?? []);

        return redirect()
            ->route('settings.users.index')
            ->with('success', 'Role updated successfully.');
    }

    public function destroy(Request $request, Role $role)
    {
        $this->ensureAdmin($request);

        if (in_array($role->name, ['admin', 'doctor', 'user'])) {
            return back()->with('error', 'Core system roles cannot be deleted.');
        }

        $role->delete();

        return redirect()
            ->route('settings.users.index')
            ->with('success', 'Role deleted successfully.');
    }
}