<?php

namespace App\Http\Controllers;

use App\Models\GaitSession;
use Illuminate\Http\Request;

class GaitEventController extends Controller
{
    public function store(Request $request, GaitSession $gaitSession)
    {
        if ($gaitSession->ended_at !== null) {
            return response()->json([
                'message' => 'Cannot record events for a completed session.',
            ], 422);
        }

        $validated = $request->validate([
            'device_id' => ['nullable', 'exists:devices,id'],
            'type' => [
                'required',
                'in:heel_strike,toe_off,step,fog,suspected_fall',
            ],
            'started_at' => ['nullable', 'date'],
            'duration_ms' => ['nullable', 'integer', 'min:0'],
            'payload' => ['nullable', 'array'],
        ]);

        $event = $gaitSession->events()->create([
            'device_id' => $validated['device_id']
                ?? $gaitSession->left_device_id
                ?? $gaitSession->right_device_id,

            'type' => $validated['type'],
            'started_at' => $validated['started_at'] ?? now(),
            'duration_ms' => $validated['duration_ms'] ?? null,
            'payload' => $validated['payload'] ?? null,
        ]);

        // Automatically create an alert for FOG detection.
        if ($event->type === 'fog') {
            $gaitSession->alerts()->create([
                'type' => 'fog',
                'severity' => 'high',
                'message' => 'Freezing of gait detected during this session.',
            ]);
        }

        // Automatically create a critical alert for a suspected fall.
        if ($event->type === 'suspected_fall') {
            $gaitSession->alerts()->create([
                'type' => 'suspected_fall',
                'severity' => 'critical',
                'message' => 'A possible fall has been detected. Please check on the patient immediately.',
            ]);
        }

        return response()->json([
            'message' => 'Gait event recorded successfully.',
            'event' => $event,
        ], 201);
    }
}
