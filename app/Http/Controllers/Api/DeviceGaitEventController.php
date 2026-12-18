<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GaitSession;
use App\Models\SmsNotification;
use App\Services\SmsHubService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class DeviceGaitEventController extends Controller
{
    public function store(Request $request, SmsHubService $smsHubService): JsonResponse
    {
        $device = $request->attributes->get('device');

        if (!$device) {
            return response()->json([
                'message' => 'Device authentication failed.',
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'session_id' => ['required', 'integer', 'exists:gait_sessions,id'],
            'type' => [
                'required',
                'in:heel_strike,toe_off,step,fog,suspected_fall',
            ],
            'started_at' => ['nullable', 'date'],
            'duration_ms' => ['nullable', 'integer', 'min:0'],
            'payload' => ['nullable', 'array'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Invalid gait event data.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $session = GaitSession::with('patient')->findOrFail(
            $request->input('session_id')
        );

        if (!in_array($device->id, [
            $session->left_device_id,
            $session->right_device_id,
        ])) {
            return response()->json([
                'message' => 'This device is not assigned to the gait session.',
            ], 403);
        }

        if ($session->ended_at !== null) {
            return response()->json([
                'message' => 'Cannot record events for a completed session.',
            ], 422);
        }

        $data = $validator->validated();

        $event = $session->events()->create([
            'device_id' => $device->id,
            'type' => $data['type'],
            'started_at' => $data['started_at'] ?? now(),
            'duration_ms' => $data['duration_ms'] ?? null,
            'payload' => $data['payload'] ?? null,
        ]);

        $device->forceFill([
            'last_seen_at' => now(),
        ])->save();

        $alert = null;

        if ($event->type === 'fog') {
            $alert = $session->alerts()->create([
                'type' => 'fog',
                'severity' => 'high',
                'message' => 'Freezing of gait detected during this session.',
            ]);
        }

        if ($event->type === 'suspected_fall') {
            $alert = $session->alerts()->create([
                'type' => 'suspected_fall',
                'severity' => 'critical',
                'message' => 'A possible fall has been detected. Please check on the patient immediately.',
            ]);

            $this->notifyEmergencyContactForSuspectedFall($session, $event, $alert, $smsHubService);
        }

        return response()->json([
            'message' => 'Device gait event recorded successfully.',
            'event' => $event,
        ], 201);
    }

    private function notifyEmergencyContactForSuspectedFall(
        GaitSession $session,
        \App\Models\GaitEvent $event,
        \App\Models\Alert $alert,
        SmsHubService $smsHubService
    ): void {
        if (SmsNotification::query()->where('event_id', $event->id)->exists()) {
            return;
        }

        // Prevent duplicate SMS for duplicate fall requests within the same session.
        $duplicateExists = SmsNotification::query()
            ->whereHas('event', function ($query) use ($session) {
                $query->where('session_id', $session->id)
                    ->where('type', 'suspected_fall');
            })
            ->whereIn('status', ['pending', 'queued', 'sent'])
            ->exists();

        if ($duplicateExists) {
            SmsNotification::query()->create([
                'event_id' => $event->id,
                'alert_id' => $alert->id,
                'recipient_phone' => is_string($session->patient?->emergency_contact_phone) && trim($session->patient->emergency_contact_phone) !== ''
                    ? trim($session->patient->emergency_contact_phone)
                    : 'missing',
                'status' => 'skipped',
                'error_message' => 'SMS not sent: duplicate suspected fall notification already exists for this session.',
            ]);
            return;
        }

        $patient = $session->patient;
        $phone = is_string($patient?->emergency_contact_phone)
            ? trim($patient->emergency_contact_phone)
            : '';

        $baseAttributes = [
            'event_id' => $event->id,
            'alert_id' => $alert->id,
            'recipient_phone' => $phone !== '' ? $phone : 'missing',
        ];

        if (!$patient || !$patient->hasCurrentConsent()) {
            SmsNotification::query()->create($baseAttributes + [
                'status' => 'skipped',
                'error_message' => 'SMS not sent: patient consent is missing or has been withdrawn.',
            ]);
            return;
        }

        $contactName = is_string($patient?->emergency_contact_name) ? trim($patient->emergency_contact_name) : '';
        if ($contactName === '') {
            SmsNotification::query()->create($baseAttributes + [
                'status' => 'skipped',
                'error_message' => 'SMS not sent: emergency contact name is missing.',
            ]);
            return;
        }

        if ($phone === '') {
            SmsNotification::query()->create($baseAttributes + [
                'status' => 'skipped',
                'error_message' => 'SMS not sent: emergency contact phone is missing.',
            ]);
            return;
        }

        if (!$patient->hasValidEmergencyPhone()) {
            SmsNotification::query()->create($baseAttributes + [
                'status' => 'skipped',
                'error_message' => 'SMS not sent: emergency contact phone is invalid.',
            ]);
            return;
        }

        if (!config('services.smshub.enabled')) {
            SmsNotification::query()->create($baseAttributes + [
                'status' => 'skipped',
                'error_message' => 'SMS not sent: SMS alerts are disabled.',
            ]);
            return;
        }

        $notification = SmsNotification::query()->create($baseAttributes + [
            'status' => 'pending',
        ]);

        $message = sprintf(
            'SMARTSTEP ALERT: A possible fall has been detected for %s at %s. Please check on the patient immediately.',
            $patient->name,
            $event->started_at?->format('Y-m-d H:i:s') ?? now()->format('Y-m-d H:i:s')
        );

        try {
            $result = $smsHubService->send($phone, $message);
            $data = is_array($result['data'] ?? null) ? $result['data'] : [];
            $providerStatus = is_string($data['message_status'] ?? null) ? $data['message_status'] : null;
            // Treat queued/test_passed (and any other non-sent ack) as queued, never delivered.
            $status = $providerStatus === 'sent' ? 'sent' : 'queued';

            $notification->forceFill([
                'status' => $status,
                'provider_message_id' => isset($data['message_id']) ? (string) $data['message_id'] : null,
                'provider_response' => $result,
                'sent_at' => now(),
                'error_message' => null,
            ])->save();
        } catch (Throwable $exception) {
            Log::warning('SMARTSTEP SMS notification failed.', [
                'event_id' => $event->id,
                'alert_id' => $alert->id,
            ]);

            $notification->forceFill([
                'status' => 'failed',
                'error_message' => $exception->getMessage(),
            ])->save();
        }
    }
}
