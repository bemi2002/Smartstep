<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Device;
use App\Models\GaitEvent;
use App\Models\GaitSession;
use App\Models\SmsNotification;
use App\Models\Telemetry;
use Carbon\Carbon;
use Illuminate\Support\Str;

class AlertService
{
    public const HR_HIGH = 130;
    public const HR_LOW = 50;
    public const TEMP_DIFF_MAX = 2.0;
    public const BATTERY_LOW = 20;
    public const COOLDOWN_MINUTES = 5;

    public static function checkTelemetry(Telemetry $telemetry): void
    {
        $session = $telemetry->session;

        if (!$session || $session->ended_at) {
            return;
        }

        // Heart rate
        if ($telemetry->hr !== null) {
            if ($telemetry->hr > self::HR_HIGH) {
                self::createIfNotRecent(
                    $session->id,
                    'abnormal_heart_rate',
                    'critical',
                    "Heart rate too high: {$telemetry->hr} BPM"
                );
            } elseif ($telemetry->hr < self::HR_LOW) {
                self::createIfNotRecent(
                    $session->id,
                    'abnormal_heart_rate',
                    'high',
                    "Heart rate too low: {$telemetry->hr} BPM"
                );
            }
        }

        // Temperature difference
        $left = $telemetry->skin_temp_left_c;
        $right = $telemetry->skin_temp_right_c;

        if ($left !== null && $right !== null) {
            $diff = abs((float) $left - (float) $right);
            if ($diff > self::TEMP_DIFF_MAX) {
                self::createIfNotRecent(
                    $session->id,
                    'temperature_difference',
                    'medium',
                    sprintf('Foot temperature difference of %.1f°C (Left %.1f°C / Right %.1f°C)', $diff, $left, $right)
                );
            }
        }

        // Low battery
        if ($telemetry->battery_pct !== null && $telemetry->battery_pct <= self::BATTERY_LOW) {
            self::createIfNotRecent(
                $session->id,
                'low_battery',
                'medium',
                "Device battery low: {$telemetry->battery_pct}%"
            );
        }
    }

    public static function checkGaitEvent(GaitEvent $event): void
    {
        $session = $event->session;
        if (!$session) {
            return;
        }

        $type = strtolower((string) $event->type);

        if ($type === 'fog') {
            self::createIfNotRecent(
                $session->id,
                'fog',
                'high',
                'Freezing of Gait (FOG) episode detected',
                $event->duration_ms ? ['duration_ms' => $event->duration_ms] : null
            );
        }

        if ($type === 'suspected_fall') {
            $alert = self::createIfNotRecent(
                $session->id,
                'suspected_fall',
                'critical',
                'Suspected fall detected from device sensors'
            );

            if ($alert) {
                self::maybeSendEmergencySms($session, $event, $alert);
            }
        }
    }

    public static function checkDeviceHeartbeat(Device $device): void
    {
        if (!$device->last_seen_at) {
            return;
        }

        if ($device->last_seen_at->gt(now()->subMinutes(10))) {
            return;
        }

        $session = GaitSession::where('patient_id', $device->patient_id)
            ->whereNull('ended_at')
            ->where('type', '!=', 'gps_tracking')
            ->latest('started_at')
            ->first();

        if (!$session) {
            return;
        }

        self::createIfNotRecent(
            $session->id,
            'device_disconnected',
            'high',
            "Device {$device->serial} has not sent a heartbeat for over 10 minutes.",
            ['device_id' => $device->id, 'serial' => $device->serial]
        );
    }

    /**
     * Create an alert unless the same (session, type) alert was created within the cooldown window.
     */
    public static function createIfNotRecent(
        int $sessionId,
        string $type,
        string $severity,
        string $message,
        ?array $payload = null
    ): ?Alert {
        $recent = Alert::where('session_id', $sessionId)
            ->where('type', $type)
            ->where('created_at', '>=', now()->subMinutes(self::COOLDOWN_MINUTES))
            ->exists();

        if ($recent) {
            return null;
        }

        $alert = Alert::create([
            'session_id' => $sessionId,
            'type' => $type,
            'severity' => $severity,
            'message' => $payload ? $message . ' ' . json_encode($payload) : $message,
        ]);

        return $alert;
    }

    protected static function maybeSendEmergencySms(GaitSession $session, GaitEvent $event, Alert $alert): void
    {
        $patient = $session->patient;
        if (!$patient) {
            return;
        }

        $phone = $patient->emergency_contact_phone ?? null;
        $name = $patient->emergency_contact_name ?? null;

        $smsEnabled = (bool) config('services.sms.enabled', false);
        $hasConsent = method_exists($patient, 'hasCurrentConsent') ? $patient->hasCurrentConsent() : false;
        $validPhone = method_exists($patient, 'hasValidEmergencyPhone') ? $patient->hasValidEmergencyPhone() : !empty($phone);

        $status = 'queued';
        $providerMessageId = null;
        $providerResponse = null;
        $error = null;

        if (!$hasConsent) {
            $status = 'skipped';
            $error = 'Customer has not granted current consent for emergency SMS.';
        } elseif (!$validPhone || !$phone) {
            $status = 'skipped';
            $error = 'Emergency contact phone is invalid or missing.';
        } elseif (!$smsEnabled) {
            $status = 'skipped';
            $providerMessageId = 'SMARTSTEP-LOCAL-TEST';
            $providerResponse = ['mode' => 'test', 'note' => 'SMS provider disabled in config.'];
        } else {
            // Real send is handled by your existing SMS service/queue. We record as queued here.
            $providerResponse = ['mode' => 'provider', 'queued_at' => now()->toIso8601String()];
        }

        SmsNotification::create([
            'event_id' => $event->id,
            'alert_id' => $alert->id,
            'recipient_phone' => $phone ?: 'N/A',
            'status' => $status,
            'provider_message_id' => $providerMessageId,
            'provider_response' => $providerResponse,
            'error_message' => $error,
            'sent_at' => $status === 'sent' ? now() : null,
        ]);
    }
}