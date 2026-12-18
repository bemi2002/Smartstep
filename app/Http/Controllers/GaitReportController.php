<?php

namespace App\Http\Controllers;

use App\Models\GaitSession;
use Barryvdh\DomPDF\Facade\Pdf;

class GaitReportController extends Controller
{
    public function download(GaitSession $gaitSession)
    {
        $gaitSession->load([
            'patient',
            'leftDevice',
            'rightDevice',
        ]);

        $telemetry = $gaitSession->telemetry()
            ->orderBy('recorded_at')
            ->get();

        $events = $gaitSession->events()
            ->orderBy('started_at')
            ->get();

        $alerts = $gaitSession->alerts()
            ->orderBy('created_at')
            ->get();

        // Calculate sensor averages.
        $average = function ($field) use ($telemetry) {
            $values = $telemetry
                ->pluck($field)
                ->filter(fn ($value) => $value !== null)
                ->map(fn ($value) => (float) $value);

            return $values->isEmpty()
                ? 'N/A'
                : round($values->avg(), 1);
        };

        // FOG episode analysis.
        $fogEvents = $events->where('type', 'fog');

        $fogDurations = $fogEvents
            ->pluck('duration_ms')
            ->filter(fn ($duration) => $duration !== null)
            ->map(fn ($duration) => (float) $duration);

        $fogAnalysis = [
            'total_episodes' => $fogEvents->count(),

            'average_duration' => $fogDurations->isEmpty()
                ? null
                : round($fogDurations->avg(), 2),

            'longest_duration' => $fogDurations->isEmpty()
                ? null
                : $fogDurations->max(),

            'episodes' => $fogEvents->values(),
        ];

        // Suspected fall analysis.
        $fallEvents = $events->where('type', 'suspected_fall');

        $fallAnalysis = [
            'total_falls' => $fallEvents->count(),
            'events' => $fallEvents->values(),
        ];

        // Gait and sensor summary.
        $summary = [
            'total_readings' => $telemetry->count(),

            'average_heart_rate' => $average('hr'),
            'average_temperature' => $average('skin_temp_c'),

            'average_heel_pressure' => $average('fsr_heel'),
            'average_toe_pressure' => $average('fsr_toe'),
            'average_met1_pressure' => $average('fsr_met1'),
            'average_met5_pressure' => $average('fsr_met5'),

            'total_steps' => $events->where('type', 'step')->count(),
            'heel_strikes' => $events->where('type', 'heel_strike')->count(),
            'toe_offs' => $events->where('type', 'toe_off')->count(),

            'fog_events' => $fogEvents->count(),
            'suspected_falls' => $fallEvents->count(),

            'average_stance_duration' => $this->averageEventDuration(
                $events,
                'toe_off'
            ),
        ];

        // Alert summary.
        $alertSummary = [
            'total' => $alerts->count(),

            'high' => $alerts->where('severity', 'high')->count(),

            'critical' => $alerts->where('severity', 'critical')->count(),

            'alerts' => $alerts,
        ];

        $pdf = Pdf::loadView('reports.gait-session', [
            'session' => $gaitSession,
            'telemetry' => $telemetry,
            'events' => $events,
            'summary' => $summary,
            'fogAnalysis' => $fogAnalysis,
            'fallAnalysis' => $fallAnalysis,
            'alertSummary' => $alertSummary,
        ])->setPaper('a4', 'portrait');

        return $pdf->download(
            'SMARTSTEP-Session-' . $gaitSession->id . '-Report.pdf'
        );
    }

    private function averageEventDuration($events, $type)
    {
        $durations = $events
            ->where('type', $type)
            ->pluck('duration_ms')
            ->filter(fn ($duration) => $duration !== null)
            ->map(fn ($duration) => (float) $duration);

        return $durations->isEmpty()
            ? null
            : round($durations->avg(), 2);
    }
}
