<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PatientConsentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['view patients','create patients','edit patients','delete patients','view dashboard'] as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $doctor = Role::firstOrCreate(['name' => 'doctor', 'guard_name' => 'web']);
        $admin->syncPermissions(Permission::all());
        $doctor->syncPermissions(['view dashboard','view patients','create patients','edit patients']);
    }

    private function makeDoctor(): User
    {
        $u = User::factory()->create();
        $u->assignRole('doctor');
        return $u;
    }

    private function makePatient(User $doctor, array $overrides = []): Patient
    {
        return Patient::create(array_merge([
            'clinician_id' => $doctor->id,
            'code' => 'PAT-CONSENT-1',
            'name' => 'Consent Patient',
            'emergency_contact_name' => 'Family Contact',
            'emergency_contact_phone' => '0911234567',
            'consent_at' => null,
            'consent_withdrawn_at' => null,
        ], $overrides));
    }

    public function test_consent_can_be_granted_and_date_recorded(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient($doctor);

        $response = $this->actingAs($doctor)->post(route('patients.consent.grant', $patient));
        $response->assertRedirect(route('patients.show', $patient));

        $patient->refresh();
        $this->assertNotNull($patient->consent_at);
        $this->assertNull($patient->consent_withdrawn_at);
        $this->assertTrue($patient->hasCurrentConsent());
        $this->assertDatabaseHas('patient_consent_events', [
            'patient_id' => $patient->id,
            'action' => 'granted',
            'recorded_by' => $doctor->id,
        ]);
        $this->assertNotNull($patient->consentEvents()->first()->recorded_at);
    }

    public function test_consent_can_be_withdrawn_and_withdrawal_date_recorded(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient($doctor, ['consent_at' => now()->subDay()]);

        $response = $this->actingAs($doctor)->post(route('patients.consent.withdraw', $patient));
        $response->assertRedirect(route('patients.show', $patient));

        $patient->refresh();
        $this->assertNotNull($patient->consent_at);
        $this->assertNotNull($patient->consent_withdrawn_at);
        $this->assertFalse($patient->hasCurrentConsent());
        $this->assertSame('withdrawn', $patient->consentStatus());
        $this->assertDatabaseHas('patient_consent_events', [
            'patient_id' => $patient->id,
            'action' => 'withdrawn',
            'recorded_by' => $doctor->id,
        ]);
    }

    public function test_missing_emergency_contact_blocks_consent_grant(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient($doctor, ['emergency_contact_name' => null, 'emergency_contact_phone' => null]);

        $response = $this->actingAs($doctor)->post(route('patients.consent.grant', $patient));
        $response->assertRedirect();
        $response->assertSessionHas('error');

        $patient->refresh();
        $this->assertNull($patient->consent_at);
        $this->assertDatabaseCount('patient_consent_events', 0);
    }

    public function test_invalid_emergency_phone_is_rejected_on_patient_update(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient($doctor);

        $response = $this->actingAs($doctor)->patch(route('patients.update', $patient), [
            'name' => $patient->name,
            'emergency_contact_name' => 'Contact',
            'emergency_contact_phone' => '12345', // invalid
        ]);

        $response->assertSessionHasErrors('emergency_contact_phone');
        $this->assertSame('0911234567', $patient->refresh()->emergency_contact_phone);
    }

    public function test_valid_ethiopian_phone_formats_are_accepted(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient($doctor);
        $valid = ['0911234567','0711234567','+251911234567','+251711234567','251911234567','251711234567'];

        foreach ($valid as $i => $phone) {
            $response = $this->actingAs($doctor)->patch(route('patients.update', $patient), [
                'name' => $patient->name,
                'emergency_contact_name' => 'Contact',
                'emergency_contact_phone' => $phone,
            ]);
            $response->assertSessionHasNoErrors();
            $this->assertSame($phone, $patient->refresh()->emergency_contact_phone, "Failed for $phone");
        }
    }

    public function test_patient_create_does_not_auto_grant_consent(): void
    {
        $doctor = $this->makeDoctor();

        $response = $this->actingAs($doctor)->post(route('patients.store'), [
            'name' => 'New Patient',
            'emergency_contact_name' => 'Family',
            'emergency_contact_phone' => '0911234567',
        ]);

        $response->assertRedirect();
        $patient = Patient::where('name', 'New Patient')->firstOrFail();
        $this->assertNull($patient->consent_at);
        $this->assertNull($patient->consent_withdrawn_at);
        $this->assertFalse($patient->hasCurrentConsent());
    }

    public function test_consent_history_is_shown_on_patient_profile(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient($doctor);
        $this->actingAs($doctor)->post(route('patients.consent.grant', $patient));
        $this->actingAs($doctor)->post(route('patients.consent.withdraw', $patient));

        $response = $this->actingAs($doctor)->get(route('patients.show', $patient));
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Patients/Show')
            ->where('patient.consent_status', 'withdrawn')
            ->where('patient.has_current_consent', false)
            ->has('patient.consent_events', 2)
        );
    }
}
