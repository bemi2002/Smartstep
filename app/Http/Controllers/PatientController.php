<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PatientController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->can('view patients'), 403);

        $query = Patient::query()
            ->with(['clinician:id,name,email', 'user:id,name,email'])
            ->orderByDesc('created_at');

        if ($user->hasRole('doctor') && ! $user->hasRole('admin')) {
            $query->where('clinician_id', $user->id);
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        return Inertia::render('Patients/Index', [
            'patients' => $query->paginate(20)->withQueryString(),
            'filters' => [
                'search' => $request->string('search')->toString(),
            ],
            'clinicians' => $this->clinicianOptions($user),
            'users' => $this->userOptions($user),
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->can('create patients'), 403);

        return Inertia::render('Patients/Create', [
            'clinicians' => $this->clinicianOptions($user),
            'users' => $this->userOptions($user),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->can('create patients'), 403);

        $validated = $this->validatePatient($request);

        if ($user->hasRole('doctor') && ! $user->hasRole('admin')) {
            $validated['clinician_id'] = $user->id;
            $validated['user_id'] = null;
        }

        if (empty($validated['code'])) {
            $validated['code'] = $this->generateUniqueCode();
        }

        // Consent is managed explicitly via grant/withdraw actions, not on create.
        $validated['consent_at'] = null;
        $validated['consent_withdrawn_at'] = null;

        $patient = Patient::create($validated);

        return Redirect::route('patients.show', $patient)
            ->with('success', 'Customer created successfully. Record consent explicitly before enabling emergency SMS.');
    }

    public function show(Request $request, Patient $patient): Response
    {
        $this->authorizePatientAccess($request, $patient, 'view patients');

        $patient->load([
            'clinician:id,name,email',
            'user:id,name,email',
            'consentEvents.recorder:id,name',
        ]);

        return Inertia::render('Patients/Show', [
            'patient' => array_merge($patient->toArray(), [
                'consent_status' => $patient->consentStatus(),
                'has_current_consent' => $patient->hasCurrentConsent(),
                'has_valid_emergency_phone' => $patient->hasValidEmergencyPhone(),
                'has_emergency_contact' => $patient->hasEmergencyContact(),
                'sms_eligible' => $patient->isEligibleForEmergencySms(),
            ]),
        ]);
    }

    public function edit(Request $request, Patient $patient): Response
    {
        $this->authorizePatientAccess($request, $patient, 'edit patients');

        $patient->load(['clinician:id,name,email', 'user:id,name,email']);

        return Inertia::render('Patients/Edit', [
            'patient' => $patient->only([
                'id',
                'user_id',
                'clinician_id',
                'code',
                'name',
                'birth_date',
                'sex',
                'height_cm',
                'weight_kg',
                'notes',
                'emergency_contact_name',
                'emergency_contact_phone',
                'consent_at',
                'consent_withdrawn_at',
                'clinician',
                'user',
            ]),
            'clinicians' => $this->clinicianOptions($request->user()),
            'users' => $this->userOptions($request->user()),
        ]);
    }

    public function update(Request $request, Patient $patient): RedirectResponse
    {
        $this->authorizePatientAccess($request, $patient, 'edit patients');

        $validated = $this->validatePatient($request, $patient);

        $user = $request->user();

        if ($user->hasRole('doctor') && ! $user->hasRole('admin')) {
            $validated['clinician_id'] = $user->id;
            $validated['user_id'] = $patient->user_id;
        }

        // Consent is managed explicitly via grant/withdraw actions.
        unset($validated['consent_at'], $validated['consent_withdrawn_at']);

        $patient->update($validated);

        return Redirect::route('patients.show', $patient)
            ->with('success', 'Customer updated successfully.');
    }

    public function grantConsent(Request $request, Patient $patient): RedirectResponse
    {
        $this->authorizePatientAccess($request, $patient, 'edit patients');

        $name = is_string($patient->emergency_contact_name) ? trim($patient->emergency_contact_name) : '';
        $phone = is_string($patient->emergency_contact_phone) ? trim($patient->emergency_contact_phone) : '';

        if ($name === '' || $phone === '') {
            return Redirect::back()->with('error', 'Emergency contact name and phone number are required before recording consent.');
        }

        if (!$patient->hasValidEmergencyPhone()) {
            return Redirect::back()->with('error', 'A valid Ethiopian emergency contact phone number is required before recording consent.');
        }

        $now = now();
        $patient->forceFill([
            'consent_at' => $now,
            'consent_withdrawn_at' => null,
        ])->save();

        $patient->consentEvents()->create([
            'recorded_by' => $request->user()->id,
            'action' => 'granted',
            'recorded_at' => $now,
            'notes' => 'Consent granted for emergency SMS notifications.',
        ]);

        return Redirect::route('patients.show', $patient)
            ->with('success', 'Customer consent recorded successfully.');
    }

    public function withdrawConsent(Request $request, Patient $patient): RedirectResponse
    {
        $this->authorizePatientAccess($request, $patient, 'edit patients');

        $now = now();
        $patient->forceFill([
            'consent_withdrawn_at' => $now,
        ])->save();

        $patient->consentEvents()->create([
            'recorded_by' => $request->user()->id,
            'action' => 'withdrawn',
            'recorded_at' => $now,
            'notes' => 'Consent withdrawn for emergency SMS notifications.',
        ]);

        return Redirect::route('patients.show', $patient)
            ->with('success', 'Customer consent withdrawn. Future emergency SMS notifications are disabled for this customer.');
    }

    public function destroy(Request $request, Patient $patient): RedirectResponse
    {
        $this->authorizePatientAccess($request, $patient, 'delete patients');

        if ($message = $this->deletionBlockedReason($patient)) {
            return Redirect::back()->with('error', $message);
        }

        try {
            $patient->delete();
        } catch (QueryException) {
            return Redirect::back()->with(
                'error',
                'This customer cannot be deleted because related monitoring or clinical records exist.'
            );
        }

        return Redirect::route('patients.index')
            ->with('success', 'Customer deleted successfully.');
    }

    private function validatePatient(Request $request, ?Patient $patient = null): array
    {
        return $request->validate([
            'user_id' => [
                'nullable',
                'integer',
                'exists:users,id',
                Rule::unique('patients', 'user_id')->ignore($patient?->id),
            ],
            'clinician_id' => ['nullable', 'integer', 'exists:users,id'],
            'code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('patients', 'code')->ignore($patient?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'sex' => ['nullable', 'string', Rule::in(['male', 'female', 'other'])],
            'height_cm' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
            'weight_kg' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
            'notes' => ['nullable', 'string', 'max:5000'],

            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => [
                'nullable',
                'string',
                'max:30',
                'regex:/^(?:0[79]\d{8}|\+251[79]\d{8}|251[79]\d{8})$/',
            ],
        ]);
    }

    private function authorizePatientAccess(
        Request $request,
        Patient $patient,
        string $permission
    ): void {
        $user = $request->user();

        abort_unless($user->can($permission), 403);

        if (
            $user->hasRole('doctor') &&
            ! $user->hasRole('admin') &&
            $patient->clinician_id !== $user->id
        ) {
            abort(403);
        }
    }

    private function deletionBlockedReason(Patient $patient): ?string
    {
        $checks = [
            'gaitSessions' => 'gait monitoring sessions',
            'gait_sessions' => 'gait monitoring sessions',
            'devices' => 'smart shoe devices',
            'deviceAssignments' => 'device assignments',
            'telemetry' => 'telemetry records',
            'telemetryRecords' => 'telemetry records',
            'telemetryData' => 'telemetry records',
            'reports' => 'reports',
        ];

        foreach ($checks as $relation => $label) {
            if (! method_exists($patient, $relation)) {
                continue;
            }

            $relationObj = $patient->{$relation}();

            if (method_exists($relationObj, 'exists') && $relationObj->exists()) {
                return "This customer cannot be deleted because {$label} are linked to this record.";
            }
        }

        return null;
    }

    private function clinicianOptions(User $user)
    {
        if (! $user->hasRole('admin')) {
            return [];
        }

        return User::role('doctor')
            ->select('id', 'name', 'email')
            ->orderBy('name')
            ->get();
    }

    private function userOptions(User $user)
    {
        if (! $user->hasRole('admin')) {
            return [];
        }

        return User::query()
            ->select('id', 'name', 'email')
            ->orderBy('name')
            ->get();
    }

    private function generateUniqueCode(): string
    {
        do {
            $code = 'PT-' . now()->format('Ymd') . '-' . Str::upper(Str::random(5));
        } while (Patient::where('code', $code)->exists());

        return $code;
    }
}