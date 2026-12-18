<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PatientManagementFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['view patients','create patients','edit patients','delete patients','view dashboard','manage users','manage roles','manage appointments'] as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $doctor = Role::firstOrCreate(['name' => 'doctor', 'guard_name' => 'web']);
        $user = Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
        $admin->syncPermissions(Permission::all());
        $doctor->syncPermissions(['view dashboard','view patients','create patients','edit patients','manage appointments']);
        $user->syncPermissions(['view dashboard']);
    }

    public function test_admin_can_view_patient_index_and_register_patient(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)->get(route('patients.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Patients/Index')->where('patients.total', 0));

        $this->actingAs($admin)->get(route('patients.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Patients/Create'));

        $response = $this->actingAs($admin)->post(route('patients.store'), [
            'name' => 'Jane Doe',
            'birth_date' => '1990-05-10',
            'sex' => 'female',
            'height_cm' => 165,
            'weight_kg' => 60,
            'notes' => 'First patient',
            'clinician_id' => '',
            'user_id' => '',
        ]);

        $patient = Patient::where('name', 'Jane Doe')->firstOrFail();
        $response->assertRedirect(route('patients.show', $patient));
        $this->assertNull($patient->consent_at);
        $this->assertDatabaseHas('patients', ['name' => 'Jane Doe']);
        $this->assertEquals(1, Patient::count());

        $this->actingAs($admin)->get(route('patients.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Patients/Index')
                ->where('patients.total', 1)
                ->where('patients.data.0.name', 'Jane Doe')
            );
    }

    public function test_doctor_only_sees_assigned_patients(): void
    {
        $doctor = User::factory()->create();
        $doctor->assignRole('doctor');
        $otherDoctor = User::factory()->create();
        $otherDoctor->assignRole('doctor');

        Patient::create(['name' => 'Mine', 'code' => 'PT-MINE', 'clinician_id' => $doctor->id]);
        Patient::create(['name' => 'Other', 'code' => 'PT-OTHER', 'clinician_id' => $otherDoctor->id]);

        $this->actingAs($doctor)->get(route('patients.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Patients/Index')
                ->where('patients.total', 1)
                ->where('patients.data.0.name', 'Mine')
            );
    }

    public function test_user_cannot_access_patient_management(): void
    {
        $user = User::factory()->create();
        $user->assignRole('user');

        $this->actingAs($user)->get(route('patients.index'))->assertForbidden();
        $this->actingAs($user)->get(route('patients.create'))->assertForbidden();
    }
}
