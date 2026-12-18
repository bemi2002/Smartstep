<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GpsPoint extends Model
{
    protected $fillable = [
        'session_id',
        'recorded_at',
        'lat',
        'lng',
        'speed_mps',
        'hdop',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
            'lat' => 'float',
            'lng' => 'float',
            'speed_mps' => 'float',
            'hdop' => 'float',
        ];
    }

    public function gaitSession(): BelongsTo
    {
        return $this->belongsTo(GaitSession::class, 'session_id');
    }
}