<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Telemetry extends Model
{
    use HasFactory;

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
        'skin_temp_left_c',
        'skin_temp_right_c',
        'battery_pct',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
        ];
    }

    public function session()
    {
        return $this->belongsTo(GaitSession::class, 'session_id');
    }

    public function device()
    {
        return $this->belongsTo(Device::class);
    }

    // Computed temperature difference (left - right)
    public function getTempDiffCAttribute(): ?float
    {
        if ($this->skin_temp_left_c === null || $this->skin_temp_right_c === null) {
            return null;
        }

        return round($this->skin_temp_left_c - $this->skin_temp_right_c, 2);
    }
}