<?php

namespace Tests\Feature;

use App\Models\Device;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceApiAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_device_token_authenticates_device(): void
    {
        $plain = str_repeat('a', 64);
        $device = Device::create([
            'serial' => 'SS-LEFT-0001',
            'side' => 'L',
            'token_hash' => Device::hashToken($plain),
        ]);

        $this->getJson('/api/device/ping', ['X-Device-Token' => $plain])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'device' => [
                    'id' => $device->id,
                    'serial' => 'SS-LEFT-0001',
                    'side' => 'L',
                ],
            ])
            ->assertJsonMissingPath('device.token_hash');
    }

    public function test_missing_token_is_rejected(): void
    {
        $this->getJson('/api/device/ping')
            ->assertStatus(401)
            ->assertJson(['message' => 'Device token is missing.']);
    }

    public function test_invalid_token_is_rejected(): void
    {
        Device::create([
            'serial' => 'SS-LEFT-0001',
            'side' => 'L',
            'token_hash' => Device::hashToken('valid-token'),
        ]);

        $this->getJson('/api/device/ping', ['X-Device-Token' => 'wrong-token'])
            ->assertStatus(401)
            ->assertJson(['message' => 'Invalid or revoked device token.']);
    }

    public function test_revoked_token_is_rejected(): void
    {
        $plain = 'revokable-token';
        $device = Device::create([
            'serial' => 'SS-LEFT-0001',
            'side' => 'L',
            'token_hash' => Device::hashToken($plain),
        ]);

        $device->revokeToken();

        $this->getJson('/api/device/ping', ['X-Device-Token' => $plain])
            ->assertStatus(401)
            ->assertJson(['message' => 'Invalid or revoked device token.']);
    }

    public function test_old_token_is_rejected_after_regeneration(): void
    {
        $old = 'old-token';
        $device = Device::create([
            'serial' => 'SS-LEFT-0001',
            'side' => 'L',
            'token_hash' => Device::hashToken($old),
        ]);

        $new = 'new-token';
        $device->forceFill(['token_hash' => Device::hashToken($new)])->save();

        $this->getJson('/api/device/ping', ['X-Device-Token' => $old])
            ->assertStatus(401)
            ->assertJson(['message' => 'Invalid or revoked device token.']);

        $this->getJson('/api/device/ping', ['X-Device-Token' => $new])
            ->assertOk()
            ->assertJsonPath('device.id', $device->id);
    }
}
