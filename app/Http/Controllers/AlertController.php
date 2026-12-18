<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AlertController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');

        $query = Alert::with([
            'gaitSession.patient',
            'acknowledgedBy',
        ])->latest();

        if ($status === 'unacknowledged') {
            $query->whereNull('acknowledged_at');
        } elseif ($status === 'acknowledged') {
            $query->whereNotNull('acknowledged_at');
        } else {
            $status = 'all';
        }

        $alerts = $query->paginate(10)->withQueryString();

        return Inertia::render('Alerts/Index', [
            'alerts' => $alerts,
            'filters' => [
                'status' => $status,
            ],
        ]);
    }

    public function acknowledge(Alert $alert)
    {
        if ($alert->acknowledged_at === null) {
            $alert->update([
                'acknowledged_by' => auth()->id(),
                'acknowledged_at' => now(),
            ]);
        }

        return back()->with('success', 'Alert acknowledged successfully.');
    }
}
