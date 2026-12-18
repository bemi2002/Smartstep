<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\GaitSession;
use App\Models\Patient;
use App\Models\SmsNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DeviceFallSmsNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function createDevice(string $serial, string $token): Device
    {
        return Device::create([
            'serial' => $serial,
            'side' => 'L',
            'token_hash' => Device::hashToken($token),
        ]);
    }

    private function createSession(Device $device, array $patientOverrides = []): GaitSession
    {
        $patient = Patient::create(array_merge([
            'code' => 'PAT-0001',
            'name' => 'Test Patient',
            'emergency_contact_name' => 'Abebe Kebede',
            'emergency_contact_phone' => '0911234567',
            'consent_at' => now(),
        ], $patientOverrides));

        return GaitSession::create([
            'patient_id' => $patient->id,
            'left_device_id' => $device->id,
            'started_at' => now(),
        ]);
    }

    private function postFallEvent(string $token, int $sessionId, string $startedAt = '2026-12-16 10:00:00')
    {
        return $this->postJson('/api/v1/device/events', [
            'session_id' => $sessionId,
            'type' => 'suspected_fall',
            'started_at' => $startedAt,
        ], [
            'X-Device-Token' => $token,
        ]);
    }

    public function test_end_to_end_authenticated_device_fall_triggers_sms_workflow(): void
    {
        Http::fake([
            'api.smshub.et/*' => Http::response([
                'status' => 'success',
                'data' => [
                    'message_id' => 'msg_e2e_123',
                    'message_status' => 'queued',
                    'credits_used' => 1,
                    'credits_remaining' => 99,
                ],
                'request_id' => 'req_e2e_1',
            ], 200),
        ]);
        config()->set('services.smshub.enabled', true);
        config()->set('services.smshub.api_key', 'test-key');
        config()->set('services.smshub.base_url', 'https://api.smshub.et');

        $device = $this->createDevice('SS-LEFT-0001', 'device-token-e2e');
        $session = $this->createSession($device, [
            'name' => 'Abebe Bikila',
            'emergency_contact_name' => 'Abebe Kebede',
            'emergency_contact_phone' => '0911234567',
            'consent_at' => now(),
        ]);
        $startedAt = '2026-12-16 10:15:30';

        $response = $this->postFallEvent('device-token-e2e', $session->id, $startedAt);

        $response->assertCreated()->assertJsonPath('event.type', 'suspected_fall');

        $this->assertDatabaseHas('gait_events', [
            'session_id' => $session->id,
            'device_id' => $device->id,
            'type' => 'suspected_fall',
        ]);
        $this->assertDatabaseHas('alerts', [
            'session_id' => $session->id,
            'type' => 'suspected_fall',
            'severity' => 'critical',
        ]);
        $this->assertDatabaseCount('sms_notifications', 1);

        $notification = SmsNotification::query()->with('event')->firstOrFail();
        $this->assertSame('0911234567', $notification->recipient_phone);
        $this->assertSame('queued', $notification->status); // queued, never treated as delivered
        $this->assertSame('msg_e2e_123', $notification->provider_message_id);
        $this->assertNotNull($notification->sent_at);
        $this->assertSame('success', $notification->provider_response['status'] ?? null);
        $this->assertSame('queued', $notification->provider_response['data']['message_status'] ?? null);

        Http::assertSentCount(1);
        Http::assertSent(function ($request) use ($startedAt) {
            $text = (string) ($request['text'] ?? '');
            return $request->url() === 'https://api.smshub.et/api/sms'
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer test-key')
                && $request['msisdn'] === '0911234567'
                && str_contains($text, 'Abebe Bikila')
                && str_contains($text, 'possible fall')
                && str_contains($text, $startedAt);
        });
    }

    public function test_device_suspected_fall_records_event_and_alert_when_sms_disabled(): void
    {
        Http::fake();
        config()->set('services.smshub.enabled', false);

        $device = $this->createDevice('SS-LEFT-0001', 'device-token');
        $session = $this->createSession($device);

        $response = $this->postFallEvent('device-token', $session->id);

        $response->assertCreated()
            ->assertJsonPath('event.type', 'suspected_fall');

        $this->assertDatabaseHas('gait_events', [
            'session_id' => $session->id,
            'device_id' => $device->id,
            'type' => 'suspected_fall',
        ]);

        $this->assertDatabaseHas('alerts', [
            'session_id' => $session->id,
            'type' => 'suspected_fall',
            'severity' => 'critical',
        ]);

        $this->assertDatabaseHas('sms_notifications', [
            'status' => 'skipped',
            'recipient_phone' => '0911234567',
        ]);
        $this->assertStringContainsString('disabled', (string) SmsNotification::query()->first()->error_message);

        Http::assertNothingSent();
    }

    public function test_patient_without_consent_does_not_trigger_sms(): void
    {
        Http::fake();
        config()->set('services.smshub.enabled', true);
        config()->set('services.smshub.api_key', 'test-key');

        $device = $this->createDevice('SS-LEFT-0001', 'device-token');
        $session = $this->createSession($device, ['consent_at' => null]);

        $this->postFallEvent('device-token', $session->id)->assertCreated();

        $notification = SmsNotification::query()->first();
        $this->assertNotNull($notification);
        $this->assertSame('skipped', $notification->status);
        $this->assertStringContainsString('consent', (string) $notification->error_message);
        Http::assertNothingSent();
    }

    public function test_withdrawn_consent_prevents_sms(): void
    {
        Http::fake();
        config()->set('services.smshub.enabled', true);
        config()->set('services.smshub.api_key', 'test-key');

        $device = $this->createDevice('SS-LEFT-0001', 'device-token');
        $session = $this->createSession($device, [
            'consent_at' => now()->subDay(),
            'consent_withdrawn_at' => now(),
        ]);

        $this->postFallEvent('device-token', $session->id)->assertCreated();

        $this->assertDatabaseHas('gait_events', ['session_id' => $session->id, 'type' => 'suspected_fall']);
        $this->assertDatabaseHas('alerts', ['session_id' => $session->id, 'type' => 'suspected_fall']);
        $notification = SmsNotification::query()->first();
        $this->assertNotNull($notification);
        $this->assertSame('skipped', $notification->status);
        $this->assertStringContainsString('withdrawn', (string) $notification->error_message);
        Http::assertNothingSent();
    }

    public function test_patient_without_emergency_contact_phone_does_not_trigger_sms(): void
    {
        Http::fake();
        config()->set('services.smshub.enabled', true);
        config()->set('services.smshub.api_key', 'test-key');

        $device = $this->createDevice('SS-LEFT-0001', 'device-token');
        $session = $this->createSession($device, ['emergency_contact_phone' => null]);

        $this->postFallEvent('device-token', $session->id)->assertCreated();

        $notification = SmsNotification::query()->first();
        $this->assertNotNull($notification);
        $this->assertSame('skipped', $notification->status);
        $this->assertSame('missing', $notification->recipient_phone);
        $this->assertStringContainsString('phone', (string) $notification->error_message);
        Http::assertNothingSent();
    }

    public function test_valid_fall_event_sends_sms_when_enabled(): void
    {
        Http::fake([
            'api.smshub.et/*' => Http::response([
                'status' => 'success',
                'data' => [
                    'message_id' => 'msg_123',
                    'message_status' => 'queued',
                    'credits_used' => 1,
                    'credits_remaining' => 99,
                ],
                'request_id' => 'req_1',
            ], 200),
        ]);
        config()->set('services.smshub.enabled', true);
        config()->set('services.smshub.api_key', 'test-key');
        config()->set('services.smshub.base_url', 'https://api.smshub.et');

        $device = $this->createDevice('SS-LEFT-0001', 'device-token');
        $session = $this->createSession($device);

        $this->postFallEvent('device-token', $session->id)->assertCreated();

        $notification = SmsNotification::query()->first();
        $this->assertNotNull($notification);
        $this->assertSame('queued', $notification->status);
        $this->assertSame('msg_123', $notification->provider_message_id);
        $this->assertSame('0911234567', $notification->recipient_phone);
        $this->assertNotNull($notification->sent_at);
        $this->assertSame('success', $notification->provider_response['status'] ?? null);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.smshub.et/api/sms'
                && $request['msisdn'] === '0911234567'
                && str_contains($request['text'], 'possible fall')
                && str_contains($request['text'], 'Test Patient')
                && $request->hasHeader('Authorization', 'Bearer test-key');
        });
    }

    public function test_sms_provider_error_is_recorded_without_breaking_event_or_alert(): void
    {
        Http::fake([
            'api.smshub.et/*' => Http::response([
                'status' => 'error',
                'error_type' => 'insufficient_credits',
                'message' => 'Insufficient credits.',
            ], 402),
        ]);
        config()->set('services.smshub.enabled', true);
        config()->set('services.smshub.api_key', 'test-key');

        $device = $this->createDevice('SS-LEFT-0001', 'device-token');
        $session = $this->createSession($device);

        $response = $this->postFallEvent('device-token', $session->id);

        $response->assertCreated();
        $this->assertDatabaseHas('gait_events', ['session_id' => $session->id, 'type' => 'suspected_fall']);
        $this->assertDatabaseHas('alerts', ['session_id' => $session->id, 'type' => 'suspected_fall']);

        $notification = SmsNotification::query()->first();
        $this->assertNotNull($notification);
        $this->assertSame('failed', $notification->status);
        $this->assertStringContainsString('402', (string) $notification->error_message);
        $this->assertNull($notification->provider_message_id);
    }

    public function test_duplicate_fall_request_does_not_send_second_sms(): void
    {
        Http::fake([
            'api.smshub.et/*' => Http::response([
                'status' => 'success',
                'data' => [
                    'message_id' => 'msg_123',
                    'message_status' => 'queued',
                ],
            ], 200),
        ]);
        config()->set('services.smshub.enabled', true);
        config()->set('services.smshub.api_key', 'test-key');

        $device = $this->createDevice('SS-LEFT-0001', 'device-token');
        $session = $this->createSession($device);

        $this->postFallEvent('device-token', $session->id, '2026-12-16 10:00:00')->assertCreated();
        $this->postFallEvent('device-token', $session->id, '2026-12-16 10:00:05')->assertCreated();

        $this->assertDatabaseCount('gait_events', 2);
        $this->assertDatabaseCount('alerts', 2);
        // Only one real SMS was sent; second is recorded as skipped duplicate.
        Http::assertSentCount(1);
        $this->assertSame(1, SmsNotification::query()->whereIn('status', ['queued', 'sent', 'pending'])->count());
        $this->assertSame(1, SmsNotification::query()->where('status', 'skipped')->count());
        $this->assertDatabaseCount('sms_notifications', 2);
    }

    public function test_simulated_dashboard_fall_does_not_trigger_sms(): void
    {
        Http::fake();
        config()->set('services.smshub.enabled', true);
        config()->set('services.smshub.api_key', 'test-key');

        $user = User::factory()->create();
        $patient = Patient::create([
            'code' => 'PAT-WEB-1',
            'name' => 'Dashboard Patient',
            'emergency_contact_phone' => '0911234567',
            'consent_at' => now(),
        ]);
        $session = GaitSession::create([
            'patient_id' => $patient->id,
            'started_at' => now(),
        ]);

        $this->actingAs($user)
            ->postJson(route('gait-events.store', $session), [
                'type' => 'suspected_fall',
                'payload' => ['detection_method' => 'controlled_demo_simulation', 'simulated' => true],
            ])
            ->assertCreated();

        $this->assertDatabaseHas('alerts', [
            'session_id' => $session->id,
            'type' => 'suspected_fall',
        ]);
        $this->assertDatabaseCount('sms_notifications', 0);
        Http::assertNothingSent();
    }

    public function test_fog_event_does_not_trigger_sms(): void
    {
        Http::fake();
        config()->set('services.smshub.enabled', true);
        config()->set('services.smshub.api_key', 'test-key');

        $device = $this->createDevice('SS-LEFT-0001', 'device-token');
        $session = $this->createSession($device);

        $this->postJson('/api/v1/device/events', [
            'session_id' => $session->id,
            'type' => 'fog',
            'started_at' => '2026-12-16 10:00:00',
        ], [
            'X-Device-Token' => 'device-token',
        ])->assertCreated();

        $this->assertDatabaseHas('alerts', ['type' => 'fog', 'severity' => 'high']);
        $this->assertDatabaseCount('sms_notifications', 0);
        Http::assertNothingSent();
    }
}
