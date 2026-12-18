<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FogAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_fog_event_automatically_creates_high_severity_alert(): void
    {
        $user = User::factory()->create();

        $patientId = DB::table('patients')->insertGetId([
            'code' => 'TEST-FOG-001',
            'name' => 'Test Patient',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sessionId = DB::table('gait_sessions')->insertGetId([
            'patient_id' => $patientId,
            'started_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->postJson(
            route('gait-events.store', $sessionId),
            [
                'type' => 'fog',
                'duration_ms' => 2000,
                'payload' => ['test' => true],
            ]
        );

        $response->assertCreated()
            ->assertJsonPath('event.type', 'fog');

        $this->assertDatabaseHas('alerts', [
            'session_id' => $sessionId,
            'type' => 'fog',
            'severity' => 'high',
            'message' => 'Freezing of gait detected during this session.',
        ]);
    }
}
