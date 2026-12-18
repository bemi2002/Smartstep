<?php

namespace Tests\Feature;

use App\Models\Device;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceConfigApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_device_can_retrieve_configuration(): void
    {
        $plainToken = 'temporary-test-device-token';

        $device = Device::create([
            'serial' => 'SMARTSTEP-TEST-001',
            'side' => 'L',
            'token_hash' => Device::hashToken($plainToken),
            'firmware_version' => '1.0.0',
            'battery_pct' => 85,
        ]);

        $response = $this->getJson('/api/v1/device/config', [
            'X-Device-Token' => $plainToken,
        ]);

        $response->assertOk()
            ->assertJson([
                'message' => 'Device configuration retrieved successfully.',
                'device' => [
                    'serial' => 'SMARTSTEP-TEST-001',
                    'side' => 'L',
                    'firmware_version' => '1.0.0',
                ],
                'configuration' => [],
            ])
            ->assertJsonMissingPath('device.token')
            ->assertJsonMissingPath('device.token_hash');
    }

    public function test_missing_device_token_returns_401(): void
    {
        $response = $this->getJson('/api/v1/device/config');

        $response->assertUnauthorized();
    }

    public function test_invalid_device_token_returns_401(): void
    {
        $response = $this->getJson('/api/v1/device/config', [
            'X-Device-Token' => 'invalid-temporary-token',
        ]);

        $response->assertUnauthorized();
    }
}