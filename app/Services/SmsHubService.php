<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SmsHubService
{
    /**
     * @return array{status:string,data:array<string,mixed>,request_id?:string}
     */
    public function send(string $phone, string $message): array
    {
        if (!config('services.smshub.enabled')) {
            throw new RuntimeException('SMS notifications are currently disabled.');
        }

        $apiKey = config('services.smshub.api_key');

        if (empty($apiKey)) {
            throw new RuntimeException('SMSHub API key is not configured.');
        }

        $baseUrl = rtrim(
            (string) config('services.smshub.base_url', 'https://api.smshub.et'),
            '/'
        );

        $response = Http::withToken($apiKey)
            ->acceptJson()
            ->timeout(30)
            ->post($baseUrl . '/api/sms', [
                'msisdn' => $phone,
                'text' => $message,
            ]);

        $result = $response->json();

        if (!$response->successful() || !is_array($result)) {
            Log::warning('SMSHub request failed.', [
                'http_status' => $response->status(),
                'has_response_body' => is_array($result),
            ]);

            throw new RuntimeException(
                'SMSHub request failed with HTTP status ' . $response->status()
            );
        }

        if (($result['status'] ?? null) !== 'success') {
            Log::warning('SMSHub did not accept the message.', [
                'error_type' => $result['error_type'] ?? null,
            ]);

            throw new RuntimeException(
                is_string($result['message'] ?? null)
                    ? $result['message']
                    : 'SMSHub did not accept the message.'
            );
        }

        return $result;
    }
}
