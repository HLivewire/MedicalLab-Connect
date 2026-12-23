<?php

namespace App\Models;

use App\Enums\LicenseStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ProfessionalLicense extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'professional_profile_id',
        'regulatory_body',
        'registration_number',
        'license_number',
        'issue_date',
        'expiry_date',
        'status',
        'document_path',
        'verified_by',
        'verified_at',
        'rejection_reason',
        'last_reminder_days',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'expiry_date' => 'date',
            'verified_at' => 'datetime',
            'status' => LicenseStatus::class,
            'last_reminder_days' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['registration_number', 'license_number', 'expiry_date', 'status', 'rejection_reason'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function professionalProfile(): BelongsTo
    {
        return $this->belongsTo(ProfessionalProfile::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isExpired(): bool
    {
        return $this->status === LicenseStatus::Expired
            || ($this->expiry_date !== null && $this->expiry_date->isPast());
    }

    public function daysUntilExpiry(): ?int
    {
        if ($this->expiry_date === null) {
            return null;
        }

        return (int) today()->diffInDays($this->expiry_date, false);
    }
}
