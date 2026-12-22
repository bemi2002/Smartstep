<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GaitEvent extends Model
{
    protected $fillable = [
        'session_id',
        'device_id',
        'type',
        'started_at',
        'duration_ms',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'payload' => 'array',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(GaitSession::class, 'session_id');
    }

    public function gaitSession(): BelongsTo
    {
        return $this->belongsTo(GaitSession::class, 'session_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function smsNotification(): HasOne
    {
        return $this->hasOne(SmsNotification::class, 'event_id');
    }
}