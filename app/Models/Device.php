<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class Device extends Model
{
    use HasFactory;

    protected $fillable = [
        'serial',
        'side',
        'firmware_version',
        'battery_pct',
        'last_seen_at',
        'patient_id',
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
        ];
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * Hash a plain device token for storage (bcrypt).
     */
    public static function hashToken(string $plainToken): string
    {
        return Hash::make($plainToken);
    }

    /**
     * Verify a plain token against this device's stored hash.
     */
    public function verifyToken(string $plainToken): bool
    {
        return !empty($this->token_hash) && Hash::check($plainToken, $this->token_hash);
    }

    /**
     * Find a Device by a plain Bearer token (since bcrypt hashes can't be queried directly).
     */
    public static function findByPlainToken(string $plainToken): ?self
    {
        return static::query()
            ->whereNotNull('token_hash')
            ->get()
            ->first(function (Device $device) use ($plainToken) {
                return Hash::check($plainToken, $device->token_hash);
            });
    }

    /**
     * Mark this device as recently seen (heartbeat / telemetry / event / gps).
     */
    public function markSeen(?int $batteryPct = null, ?string $firmwareVersion = null): void
    {
        $updates = ['last_seen_at' => now()];

        if ($batteryPct !== null) {
            $updates['battery_pct'] = max(0, min(100, $batteryPct));
        }

        if ($firmwareVersion !== null) {
            $updates['firmware_version'] = $firmwareVersion;
        }

        $this->update($updates);
    }
}