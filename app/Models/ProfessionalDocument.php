<?php

namespace App\Models;

use App\Enums\DocumentType;
use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ProfessionalDocument extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'professional_profile_id',
        'type',
        'title',
        'original_name',
        'disk',
        'file_path',
        'mime_type',
        'file_size',
        'verification_status',
        'verified_by',
        'verified_at',
        'review_notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'verification_status' => VerificationStatus::class,
            'file_size' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['type', 'title', 'verification_status', 'review_notes'])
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
}
