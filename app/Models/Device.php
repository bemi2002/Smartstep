<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Device extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'serial',
        'side',
        'firmware_version',
        'token_hash',
        'battery_pct',
        'last_seen_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'battery_pct' => 'integer',
            'last_seen_at' => 'datetime',
        ];
    }

    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    public function verifyToken(string $plainToken): bool
    {
        if ($plainToken === '' || empty($this->token_hash)) {
            return false;
        }

        return hash_equals((string) $this->token_hash, self::hashToken($plainToken));
    }

    public function revokeToken(): void
    {
        $this->forceFill(['token_hash' => null])->save();
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function leftGaitSessions(): HasMany
    {
        return $this->hasMany(GaitSession::class, 'left_device_id');
    }

    public function rightGaitSessions(): HasMany
    {
        return $this->hasMany(GaitSession::class, 'right_device_id');
    }
}
