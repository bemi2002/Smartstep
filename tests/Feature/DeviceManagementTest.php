<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DeviceManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ([
            'view dashboard','manage users','manage roles',
            'view patients','create patients','edit patients','delete patients','manage appointments',
            'view devices','create devices','edit devices','delete devices',
        ] as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $doctor = Role::firstOrCreate(['name' => 'doctor', 'guard_name' => 'web']);
        $user = Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);

        $admin->syncPermissions(Permission::all());
        $doctor->syncPermissions(['view dashboard','view patients','create patients','edit patients','manage appointments']);
        $user->syncPermissions(['view dashboard']);
    }

    private function admin(): User
    {
        $u = User::factory()->create();
        $u->assignRole('admin');
        return $u;
    }

    public function test_admin_can_register_device_token_shown_once_and_hash_stored(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('devices.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Devices/Create'));

        $response = $this->actingAs($admin)->post(route('devices.store'), [
            'serial' => 'SS-LEFT-0001',
            'side' => 'L',
            'firmware_version' => '1.0.0',
            'battery_pct' => 87,
            'last_seen_at' => '2026-12-15 10:00:00',
        ]);

        $device = Device::where('serial', 'SS-LEFT-0001')->firstOrFail();
        $response->assertRedirect(route('devices.show', $device));
        $response->assertSessionHas('device_token');
        $plain = session('device_token');

        $this->assertIsString($plain);
        $this->assertSame(64, strlen($plain));
        $this->assertSame(hash('sha256', $plain), $device->fresh()->token_hash);
        $this->assertDatabaseMissing('devices', ['token_hash' => $plain]); // raw token never stored

        // token shown once via flash prop on show
        $this->actingAs($admin)->get(route('devices.show', $device))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Devices/Show')
                ->where('device.serial', 'SS-LEFT-0001')
                ->where('deviceToken', $plain)
                ->missing('device.token_hash')
            );
    }

    public function test_duplicate_serial_is_rejected(): void
    {
        $admin = $this->admin();
        Device::create(['serial' => 'SS-LEFT-0001', 'side' => 'L', 'token_hash' => hash('sha256', 'x')]);

        $this->actingAs($admin)->post(route('devices.store'), [
            'serial' => 'SS-LEFT-0001',
            'side' => 'R',
        ])->assertSessionHasErrors('serial');
    }

    public function test_index_lists_searches_and_paginates_without_token_hash(): void
    {
        $admin = $this->admin();
        Device::create(['serial' => 'SS-LEFT-0001', 'side' => 'L', 'token_hash' => hash('sha256', 'a')]);
        Device::create(['serial' => 'SS-RIGHT-0002', 'side' => 'R', 'token_hash' => hash('sha256', 'b')]);

        $this->actingAs($admin)->get(route('devices.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Devices/Index')
                ->where('devices.total', 2)
                ->missing('devices.data.0.token_hash')
            );

        $this->actingAs($admin)->get(route('devices.index', ['search' => 'RIGHT']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('devices.total', 1)
                ->where('devices.data.0.serial', 'SS-RIGHT-0002')
            );
    }

    public function test_admin_can_edit_device_but_not_token_hash(): void
    {
        $admin = $this->admin();
        $device = Device::create(['serial' => 'SS-LEFT-0001', 'side' => 'L', 'token_hash' => hash('sha256', 'secret'), 'firmware_version' => '1.0.0']);

        $this->actingAs($admin)->patch(route('devices.update', $device), [
            'serial' => 'SS-LEFT-0009',
            'side' => 'R',
            'firmware_version' => '2.0.0',
            'battery_pct' => 55,
            'last_seen_at' => '2026-12-15 12:00:00',
            'token_hash' => 'hacked',
        ])->assertRedirect(route('devices.show', $device));

        $device->refresh();
        $this->assertSame('SS-LEFT-0009', $device->serial);
        $this->assertSame('R', $device->side);
        $this->assertSame('2.0.0', $device->firmware_version);
        $this->assertSame(hash('sha256', 'secret'), $device->token_hash);
    }

    public function test_admin_can_regenerate_token_and_old_hash_changes(): void
    {
        $admin = $this->admin();
        $device = Device::create(['serial' => 'SS-LEFT-0001', 'side' => 'L', 'token_hash' => hash('sha256', 'old')]);
        $old = $device->token_hash;

        $response = $this->actingAs($admin)->post(route('devices.regenerate-token', $device));
        $response->assertRedirect(route('devices.show', $device));
        $response->assertSessionHas('device_token');
        $newPlain = session('device_token');

        $device->refresh();
        $this->assertNotSame($old, $device->token_hash);
        $this->assertSame(hash('sha256', $newPlain), $device->token_hash);
    }

    public function test_admin_can_delete_device_without_dependent_records(): void
    {
        $admin = $this->admin();
        $device = Device::create(['serial' => 'SS-LEFT-0001', 'side' => 'L', 'token_hash' => hash('sha256', 'x')]);

        $this->actingAs($admin)->delete(route('devices.destroy', $device))
            ->assertRedirect(route('devices.index'));

        $this->assertDatabaseMissing('devices', ['id' => $device->id]);
    }

    public function test_non_admin_cannot_access_device_management(): void
    {
        $doctor = User::factory()->create();
        $doctor->assignRole('doctor');
        $user = User::factory()->create();
        $user->assignRole('user');
        $device = Device::create(['serial' => 'SS-LEFT-0001', 'side' => 'L', 'token_hash' => hash('sha256', 'x')]);

        foreach ([$doctor, $user] as $actor) {
            $this->actingAs($actor)->get(route('devices.index'))->assertForbidden();
            $this->actingAs($actor)->get(route('devices.create'))->assertForbidden();
            $this->actingAs($actor)->post(route('devices.store'), ['serial' => 'X', 'side' => 'L'])->assertForbidden();
            $this->actingAs($actor)->get(route('devices.show', $device))->assertForbidden();
            $this->actingAs($actor)->get(route('devices.edit', $device))->assertForbidden();
            $this->actingAs($actor)->patch(route('devices.update', $device), ['serial' => 'Y', 'side' => 'R'])->assertForbidden();
            $this->actingAs($actor)->post(route('devices.regenerate-token', $device))->assertForbidden();
            $this->actingAs($actor)->delete(route('devices.destroy', $device))->assertForbidden();
        }

        $this->assertDatabaseHas('devices', ['id' => $device->id]);
    }
}
