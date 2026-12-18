<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Telemetry extends Model
{
    protected $table = 'telemetry';

    protected $fillable = [
        'session_id',
        'device_id',
        'recorded_at',
        'fsr_heel',
        'fsr_toe',
        'fsr_met1',
        'fsr_met5',
        'ax',
        'ay',
        'az',
        'gx',
        'gy',
        'gz',
        'hr',
        'skin_temp_c',
        'battery_pct',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
            'fsr_heel' => 'float',
            'fsr_toe' => 'float',
            'fsr_met1' => 'float',
            'fsr_met5' => 'float',
            'hr' => 'float',
            'skin_temp_c' => 'float',
            'battery_pct' => 'integer',
        ];
    }

    public function gaitSession(): BelongsTo
    {
        return $this->belongsTo(GaitSession::class, 'session_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
