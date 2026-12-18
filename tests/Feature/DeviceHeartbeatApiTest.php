<?php

namespace Tests\Feature;

use App\Models\Device;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DeviceHeartbeatApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_heartbeat_updates_device_and_returns_status(): void
    {
        Carbon::setTestNow('2026-12-15 10:00:00');
        $plain = 'device-token';
        $device = Device::create([
            'serial' => 'SS-LEFT-0001',
            'side' => 'L',
            'token_hash' => Device::hashToken($plain),
            'battery_pct' => 50,
            'firmware_version' => '1.0.0',
            'last_seen_at' => '2026-12-01 00:00:00',
        ]);

        $response = $this->postJson('/api/v1/device/heartbeat', [
            'battery_pct' => 88,
            'firmware_version' => '1.1.0',
        ], ['X-Device-Token' => $plain]);

        $response->assertOk()
            ->assertJson([
                'message' => 'Heartbeat received.',
                'device' => [
                    'serial' => 'SS-LEFT-0001',
                    'connection_status' => 'online',
                    'battery_pct' => 88,
                    'firmware_version' => '1.1.0',
                ],
            ])
            ->assertJsonMissingPath('device.token_hash')
            ->assertJsonMissingPath('device.token');

        $device->refresh();
        $this->assertSame(88, $device->battery_pct);
        $this->assertSame('1.1.0', $device->firmware_version);
        $this->assertSame('2026-12-15 10:00:00', $device->last_seen_at?->format('Y-m-d H:i:s'));
        Carbon::setTestNow();
    }

    public function test_heartbeat_does_not_overwrite_existing_values_with_null(): void
    {
        $plain = 'device-token';
        $device = Device::create([
            'serial' => 'SS-LEFT-0001',
            'side' => 'L',
            'token_hash' => Device::hashToken($plain),
            'battery_pct' => 77,
            'firmware_version' => '2.0.0',
        ]);

        $this->postJson('/api/v1/device/heartbeat', [
            'battery_pct' => null,
            'firmware_version' => null,
        ], ['X-Device-Token' => $plain])->assertOk();

        $device->refresh();
        $this->assertSame(77, $device->battery_pct);
        $this->assertSame('2.0.0', $device->firmware_version);
        $this->assertNotNull($device->last_seen_at);
    }

    public function test_missing_or_invalid_token_returns_401(): void
    {
        Device::create([
            'serial' => 'SS-LEFT-0001',
            'side' => 'L',
            'token_hash' => Device::hashToken('real-token'),
        ]);

        $this->postJson('/api/v1/device/heartbeat', ['battery_pct' => 10])
            ->assertStatus(401)
            ->assertJson(['message' => 'Device token is missing.']);

        $this->postJson('/api/v1/device/heartbeat', ['battery_pct' => 10], ['X-Device-Token' => 'wrong'])
            ->assertStatus(401)
            ->assertJson(['message' => 'Invalid or revoked device token.']);
    }

    public function test_invalid_battery_value_returns_422(): void
    {
        $plain = 'device-token';
        Device::create([
            'serial' => 'SS-LEFT-0001',
            'side' => 'L',
            'token_hash' => Device::hashToken($plain),
        ]);

        $this->postJson('/api/v1/device/heartbeat', ['battery_pct' => 101], ['X-Device-Token' => $plain])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['battery_pct']);

        $this->postJson('/api/v1/device/heartbeat', ['battery_pct' => -1], ['X-Device-Token' => $plain])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['battery_pct']);

        $this->postJson('/api/v1/device/heartbeat', ['battery_pct' => 'abc'], ['X-Device-Token' => $plain])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['battery_pct']);
    }
}
