<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GaitSession extends Model
{
    protected $fillable = [
        'patient_id',
        'left_device_id',
        'right_device_id',
        'started_at',
        'ended_at',
        'type',
        'notes',
        'summary',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'summary' => 'array',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function leftDevice(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'left_device_id');
    }

    public function rightDevice(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'right_device_id');
    }

    public function telemetry(): HasMany
    {
        return $this->hasMany(Telemetry::class, 'session_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(GaitEvent::class, 'session_id');
    }

    public function gpsPoints(): HasMany
    {
        return $this->hasMany(GpsPoint::class, 'session_id');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class, 'session_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'session_id');
    }
}