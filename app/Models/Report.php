<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    protected $fillable = [
        'session_id',
        'path',
        'generated_by',
    ];

    public function gaitSession(): BelongsTo
    {
        return $this->belongsTo(GaitSession::class, 'session_id');
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}