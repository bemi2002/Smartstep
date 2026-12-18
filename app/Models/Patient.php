<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'clinician_id',
        'code',
        'name',
        'birth_date',
        'sex',
        'height_cm',
        'weight_kg',
        'notes',
        'emergency_contact_name',
        'emergency_contact_phone',
        'consent_at',
        'consent_withdrawn_at',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'height_cm' => 'decimal:2',
            'weight_kg' => 'decimal:2',
            'consent_at' => 'datetime',
            'consent_withdrawn_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function clinician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'clinician_id');
    }

    public function gaitSessions(): HasMany
    {
        return $this->hasMany(GaitSession::class);
    }

    public function consentEvents(): HasMany
    {
        return $this->hasMany(PatientConsentEvent::class)->latest('recorded_at')->latest('id');
    }

    public function hasValidEmergencyPhone(): bool
    {
        $phone = is_string($this->emergency_contact_phone) ? trim($this->emergency_contact_phone) : '';
        return (bool) preg_match('/^(?:0[79]\d{8}|\+251[79]\d{8}|251[79]\d{8})$/', $phone);
    }

    public function hasEmergencyContact(): bool
    {
        $name = is_string($this->emergency_contact_name) ? trim($this->emergency_contact_name) : '';
        return $name !== '' && $this->hasValidEmergencyPhone();
    }

    public function hasCurrentConsent(): bool
    {
        return $this->consent_at !== null && $this->consent_withdrawn_at === null;
    }

    public function consentStatus(): string
    {
        if ($this->hasCurrentConsent()) {
            return 'granted';
        }
        if ($this->consent_withdrawn_at !== null) {
            return 'withdrawn';
        }
        return 'missing';
    }

    public function isEligibleForEmergencySms(): bool
    {
        return $this->hasCurrentConsent() && $this->hasEmergencyContact();
    }
}
