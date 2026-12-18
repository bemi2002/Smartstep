<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alert extends Model
{
    protected $fillable = [
        'session_id',
        'type',
        'severity',
        'message',
        'acknowledged_by',
        'acknowledged_at',
    ];

    protected function casts(): array
    {
        return [
            'acknowledged_at' => 'datetime',
        ];
    }

    public function gaitSession(): BelongsTo
    {
        return $this->belongsTo(GaitSession::class, 'session_id');
    }

    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    public function smsNotifications(): HasMany
    {
        return $this->hasMany(SmsNotification::class, 'alert_id');
    }
}
