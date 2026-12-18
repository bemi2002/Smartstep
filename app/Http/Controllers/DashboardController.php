<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Device;
use App\Models\GaitSession;
use App\Models\Patient;
use App\Models\Telemetry;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        abort_unless($user->can('view dashboard'), 403);

        $isDoctor = $user->hasRole('doctor')
            && ! $user->hasRole('admin');

        // Patients visible to this user
        $patients = Patient::query();

        if ($isDoctor) {
            $patients->where('clinician_id', $user->id);
        }

        $patientIds = (clone $patients)->select('id');

        // Sessions belonging to visible patients
        $sessions = GaitSession::query()
            ->whereIn('patient_id', $patientIds);

        // Devices used by those patients
        $devices = Device::query();

        if ($isDoctor) {
            $devices->whereIn('id', function ($query) use ($patientIds) {
                $query->select('left_device_id')
                    ->from('gait_sessions')
                    ->whereIn('patient_id', $patientIds)
                    ->whereNotNull('left_device_id')
                    ->union(
                        \DB::table('gait_sessions')
                            ->select('right_device_id')
                            ->whereIn('patient_id', $patientIds)
                            ->whereNotNull('right_device_id')
                    );
            });
        }

        // Alerts belonging to visible patients
        $alerts = Alert::query();

        if ($isDoctor) {
            $alerts->whereHas('gaitSession', function ($query) use ($patientIds) {
                $query->whereIn('patient_id', $patientIds);
            });
        }

        // Recent sessions
        $recentSessions = (clone $sessions)
            ->with(['patient:id,name,code', 'leftDevice:id,serial', 'rightDevice:id,serial'])
            ->withCount('telemetry')
            ->latest('started_at')
            ->limit(5)
            ->get();

        // Seven-day telemetry activity
        $activity = Telemetry::query()
            ->whereHas('gaitSession', function ($query) use ($patientIds) {
                $query->whereIn('patient_id', $patientIds);
            })
            ->where('recorded_at', '>=', now()->subDays(6)->startOfDay())
            ->selectRaw('DATE(recorded_at) as date, COUNT(*) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Recent alerts
        $recentAlerts = (clone $alerts)
            ->with(['gaitSession.patient:id,name,code'])
            ->latest()
            ->limit(5)
            ->get();

        return Inertia::render('Dashboard', [
            'stats' => [
                'patients' => (clone $patients)->count(),
                'devices' => (clone $devices)->count(),
                'connectedDevices' => (clone $devices)
                    ->where('last_seen_at', '>=', now()->subMinutes(5))
                    ->count(),
                'activeSessions' => (clone $sessions)
                    ->whereNull('ended_at')
                    ->count(),
                'todayTelemetry' => Telemetry::query()
                    ->whereHas('gaitSession', function ($query) use ($patientIds) {
                        $query->whereIn('patient_id', $patientIds);
                    })
                    ->whereDate('recorded_at', today())
                    ->count(),
                'unacknowledgedAlerts' => (clone $alerts)
                    ->whereNull('acknowledged_at')
                    ->count(),
                'lowBatteryDevices' => (clone $devices)
                    ->whereNotNull('battery_pct')
                    ->where('battery_pct', '<=', 20)
                    ->count(),
            ],
            'recentSessions' => $recentSessions,
            'recentAlerts' => $recentAlerts,
            'activity' => $activity,
        ]);
    }
}
