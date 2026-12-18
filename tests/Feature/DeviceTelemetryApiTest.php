<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\GaitSession;
use App\Models\Patient;
use App\Models\Telemetry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceTelemetryApiTest extends TestCase
{
    use RefreshDatabase;

    private function createDevice(string $serial, string $token): Device
    {
        return Device::create([
            'serial' => $serial,
            'side' => 'L',
            'token_hash' => Device::hashToken($token),
            'battery_pct' => 80,
            'firmware_version' => '1.0.0',
        ]);
    }

    private function createGaitSession(Device $device): GaitSession
    {
        $patient = Patient::create([
            'code' => 'PAT-0001',
            'name' => 'Test Patient',
        ]);

        return GaitSession::create([
            'patient_id' => $patient->id,
            'left_device_id' => $device->id,
            'started_at' => now(),
            'type' => 'rehabilitation',
        ]);
    }

    public function test_valid_telemetry_is_saved_successfully(): void
    {
        $plain = 'device-token';
        $device = $this->createDevice('SS-LEFT-0001', $plain);
        $session = $this->createGaitSession($device);

        $response = $this->postJson('/api/v1/device/telemetry', [
            'session_id' => $session->id,
            'recorded_at' => '2026-12-15 10:00:00',
            'fsr_heel' => 450.5,
            'fsr_toe' => 320.5,
            'fsr_met1' => 280.0,
            'fsr_met5' => 210.0,
            'ax' => 0.5,
            'ay' => 1.2,
            'az' => 9.8,
            'gx' => 0.1,
            'gy' => 0.2,
            'gz' => 0.3,
            'hr' => 78,
            'skin_temp_c' => 34.5,
            'battery_pct' => 85,
        ], [
            'X-Device-Token' => $plain,
        ]);

        $response->assertCreated()
            ->assertJson([
                'message' => 'Telemetry received successfully.',
                'device_serial' => 'SS-LEFT-0001',
            ]);

        $this->assertDatabaseHas('telemetry', [
            'session_id' => $session->id,
            'device_id' => $device->id,
            'fsr_heel' => 450.5,
            'fsr_toe' => 320.5,
            'hr' => 78,
            'battery_pct' => 85,
        ]);

        $device->refresh();

        $this->assertSame(85, $device->battery_pct);
        $this->assertNotNull($device->last_seen_at);
    }

    public function test_device_cannot_send_telemetry_for_an_unassigned_session(): void
    {
        $assignedDevice = $this->createDevice('SS-LEFT-0001', 'assigned-token');
        $otherDevice = $this->createDevice('SS-LEFT-0002', 'other-token');

        $session = $this->createGaitSession($assignedDevice);

        $this->postJson('/api/v1/device/telemetry', [
            'session_id' => $session->id,
            'recorded_at' => '2026-12-15 10:00:00',
            'fsr_heel' => 400,
        ], [
            'X-Device-Token' => 'other-token',
        ])->assertStatus(403);

        $this->assertDatabaseCount('telemetry', 0);
    }

    public function test_missing_or_invalid_device_token_returns_401(): void
    {
        $device = $this->createDevice('SS-LEFT-0001', 'real-token');
        $session = $this->createGaitSession($device);

        $data = [
            'session_id' => $session->id,
            'recorded_at' => '2026-12-15 10:00:00',
            'fsr_heel' => 400,
        ];

        $this->postJson('/api/v1/device/telemetry', $data)
            ->assertStatus(401);

        $this->postJson('/api/v1/device/telemetry', $data, [
            'X-Device-Token' => 'wrong-token',
        ])->assertStatus(401);

        $this->assertDatabaseCount('telemetry', 0);
    }

    public function test_invalid_telemetry_values_return_422(): void
    {
        $plain = 'device-token';
        $device = $this->createDevice('SS-LEFT-0001', $plain);
        $session = $this->createGaitSession($device);

        $data = [
            'session_id' => $session->id,
            'recorded_at' => '2026-12-15 10:00:00',
            'fsr_heel' => -10,
            'hr' => 300,
            'skin_temp_c' => 150,
            'battery_pct' => 101,
        ];

        $this->postJson('/api/v1/device/telemetry', $data, [
            'X-Device-Token' => $plain,
        ])->assertStatus(422)
            ->assertJsonValidationErrors([
                'fsr_heel',
                'hr',
                'skin_temp_c',
                'battery_pct',
            ]);

        $this->assertDatabaseCount('telemetry', 0);
    }
}