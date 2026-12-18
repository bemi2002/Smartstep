<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Device;
use App\Models\GaitEvent;
use App\Models\GaitSession;
use App\Models\Patient;
use App\Models\SmsNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SmsNotificationHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function ensureRoles(): void
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'doctor', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
    }

    private function makeNotification(User $clinician, array $overrides = []): SmsNotification
    {
        $patient = Patient::create([
            'clinician_id' => $clinician->id,
            'code' => $overrides['code'] ?? 'PAT-001',
            'name' => $overrides['name'] ?? 'Test Patient',
            'emergency_contact_name' => 'Contact',
            'emergency_contact_phone' => $overrides['phone'] ?? '0911234567',
            'consent_at' => now(),
        ]);

        $session = GaitSession::create([
            'patient_id' => $patient->id,
            'started_at' => now(),
        ]);

        $event = GaitEvent::create([
            'session_id' => $session->id,
            'type' => 'suspected_fall',
            'started_at' => $overrides['event_time'] ?? '2026-12-16 10:00:00',
        ]);

        $alert = Alert::create([
            'session_id' => $session->id,
            'type' => 'suspected_fall',
            'severity' => 'critical',
            'message' => 'A possible fall has been detected. Please check on the patient immediately.',
        ]);

        return SmsNotification::create([
            'event_id' => $event->id,
            'alert_id' => $alert->id,
            'recipient_phone' => $overrides['phone'] ?? '0911234567',
            'status' => $overrides['status'] ?? 'queued',
            'provider_message_id' => $overrides['provider_message_id'] ?? 'msg_1',
            'provider_response' => ['status' => 'success'],
            'error_message' => $overrides['error_message'] ?? null,
            'sent_at' => now(),
        ]);
    }

    public function test_admin_can_view_sms_notification_history(): void
    {
        $this->ensureRoles();
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $doctor = User::factory()->create();
        $doctor->assignRole('doctor');

        $this->makeNotification($doctor, ['name' => 'Abebe Bikila', 'code' => 'PAT-AB', 'phone' => '0911234567', 'status' => 'queued']);

        $response = $this->actingAs($admin)->get(route('sms-notifications.index'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('SmsNotifications/Index')
            ->where('summary.total', 1)
            ->where('summary.queued', 1)
            ->where('notifications.data.0.recipient_phone', '0911234567')
            ->where('notifications.data.0.provider_message_id', 'msg_1')
            ->where('notifications.data.0.status', 'queued')
            ->where('notifications.data.0.event.gait_session.patient.name', 'Abebe Bikila')
        );
    }

    public function test_doctor_sees_only_own_patients_notifications(): void
    {
        $this->ensureRoles();
        $doctorA = User::factory()->create();
        $doctorA->assignRole('doctor');
        $doctorB = User::factory()->create();
        $doctorB->assignRole('doctor');

        $this->makeNotification($doctorA, ['name' => 'Mine', 'code' => 'PAT-MINE']);
        $this->makeNotification($doctorB, ['name' => 'Other', 'code' => 'PAT-OTHER']);

        $response = $this->actingAs($doctorA)->get(route('sms-notifications.index'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('SmsNotifications/Index')
            ->where('summary.total', 1)
            ->where('notifications.data.0.event.gait_session.patient.name', 'Mine')
        );
    }

    public function test_unauthorized_user_cannot_access_sms_notification_history(): void
    {
        $this->ensureRoles();
        $user = User::factory()->create();
        $user->assignRole('user');

        $this->actingAs($user)->get(route('sms-notifications.index'))->assertForbidden();
    }

    public function test_guest_cannot_access_sms_notification_history(): void
    {
        $this->get(route('sms-notifications.index'))->assertRedirect('/login');
    }

    public function test_search_and_status_filter_work(): void
    {
        $this->ensureRoles();
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $doctor = User::factory()->create();
        $doctor->assignRole('doctor');

        $this->makeNotification($doctor, ['name' => 'Abebe Bikila', 'code' => 'PAT-AB', 'phone' => '0911234567', 'status' => 'queued']);
        $this->makeNotification($doctor, ['name' => 'Kebede', 'code' => 'PAT-KB', 'phone' => '0999999999', 'status' => 'failed', 'provider_message_id' => null, 'error_message' => 'fail']);

        $byName = $this->actingAs($admin)->get(route('sms-notifications.index', ['search' => 'Abebe']));
        $byName->assertOk();
        $byName->assertInertia(fn ($page) => $page
            ->has('notifications.data', 1)
            ->where('notifications.data.0.event.gait_session.patient.name', 'Abebe Bikila')
        );

        $byStatus = $this->actingAs($admin)->get(route('sms-notifications.index', ['status' => 'failed']));
        $byStatus->assertOk();
        $byStatus->assertInertia(fn ($page) => $page
            ->has('notifications.data', 1)
            ->where('notifications.data.0.status', 'failed')
        );
    }
}
