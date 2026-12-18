<?php

namespace App\Http\Controllers;

use App\Models\SmsNotification;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SmsNotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user && ($user->hasRole('admin') || $user->hasRole('doctor')), 403);

        $status = (string) $request->query('status', 'all');
        $search = $request->string('search')->trim()->toString();
        $allowedStatuses = ['queued', 'sent', 'failed', 'skipped', 'pending'];

        if (!in_array($status, ['all', ...$allowedStatuses], true)) {
            $status = 'all';
        }

        $baseQuery = SmsNotification::query()
            ->whereHas('event.gaitSession.patient', function ($q) use ($user) {
                if ($user->hasRole('doctor') && !$user->hasRole('admin')) {
                    $q->where('clinician_id', $user->id);
                }
            });

        $summary = [
            'total' => (clone $baseQuery)->count(),
            'queued' => (clone $baseQuery)->where('status', 'queued')->count(),
            'sent' => (clone $baseQuery)->where('status', 'sent')->count(),
            'failed' => (clone $baseQuery)->where('status', 'failed')->count(),
            'skipped' => (clone $baseQuery)->where('status', 'skipped')->count(),
        ];

        $query = SmsNotification::query()
            ->with([
                'event:id,session_id,type,started_at',
                'event.gaitSession:id,patient_id',
                'event.gaitSession.patient:id,code,name,clinician_id',
            ])
            ->whereHas('event.gaitSession.patient', function ($q) use ($user) {
                if ($user->hasRole('doctor') && !$user->hasRole('admin')) {
                    $q->where('clinician_id', $user->id);
                }
            })
            ->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('recipient_phone', 'like', "%{$search}%")
                    ->orWhereHas('event.gaitSession.patient', function ($patientQuery) use ($search) {
                        $patientQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        $notifications = $query->paginate(10)->withQueryString();

        return Inertia::render('SmsNotifications/Index', [
            'notifications' => $notifications,
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
            'summary' => $summary,
        ]);
    }
}
