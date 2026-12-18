<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SuspectedFallAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_suspected_fall_event_creates_critical_alert(): void
    {
        $user = User::factory()->create();

        $patientId = DB::table('patients')->insertGetId([
            'code' => 'TEST-FALL-001',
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
                'type' => 'suspected_fall',
                'payload' => [
                    'detection_method' => 'simulated_fall_test',
                ],
            ]
        );

        $response->assertCreated()
            ->assertJsonPath('event.type', 'suspected_fall');

        $this->assertDatabaseHas('alerts', [
            'session_id' => $sessionId,
            'type' => 'suspected_fall',
            'severity' => 'critical',
        ]);
    }
}
