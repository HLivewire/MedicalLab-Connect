<?php

namespace App\Models;

use App\Enums\AvailabilityStatus;
use App\Enums\LabCadre;
use App\Enums\LicenseStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ProfessionalProfile extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $fillable = [
        'user_id',
        'slug',
        'gender',
        'cadre',
        'headline',
        'bio',
        'years_of_experience',
        'highest_qualification',
        'region_id',
        'district_id',
        'availability_status',
        'profile_photo_path',
        'linkedin_url',
        'is_public',
        'is_verified',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cadre' => LabCadre::class,
            'availability_status' => AvailabilityStatus::class,
            'years_of_experience' => 'integer',
            'is_public' => 'boolean',
            'is_verified' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['cadre', 'headline', 'years_of_experience', 'availability_status', 'is_public', 'is_verified'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function specializations(): BelongsToMany
    {
        return $this->belongsToMany(Specialization::class, 'professional_specialization');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'professional_skill');
    }

    public function educations(): HasMany
    {
        return $this->hasMany(Education::class)->orderByDesc('end_year');
    }

    public function workExperiences(): HasMany
    {
        return $this->hasMany(WorkExperience::class)->orderByDesc('is_current')->orderByDesc('start_date');
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(ProfessionalLicense::class)->latest();
    }

    public function latestLicense(): HasOne
    {
        return $this->hasOne(ProfessionalLicense::class)->latestOfMany();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ProfessionalDocument::class)->latest();
    }

    public function jobApplications(): HasMany
    {
        return $this->hasMany(JobApplication::class)->latest('applied_at');
    }

    public function savedJobs(): HasMany
    {
        return $this->hasMany(SavedJob::class)->latest();
    }

    public function hasActiveLicense(): bool
    {
        return $this->licenses()
            ->where('status', LicenseStatus::Active)
            ->where(function (Builder $query): void {
                $query->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', today());
            })
            ->exists();
    }

    public function completenessScore(): int
    {
        $checks = [
            filled($this->headline),
            filled($this->bio),
            $this->cadre !== null,
            $this->region_id !== null,
            $this->specializations()->exists(),
            $this->skills()->exists(),
            $this->educations()->exists(),
            $this->workExperiences()->exists(),
            $this->licenses()->exists(),
            $this->documents()->where('type', 'cv')->exists(),
        ];

        $completed = count(array_filter($checks));

        return (int) round(($completed / count($checks)) * 100);
    }

    public function avatarUrl(): string
    {
        if (filled($this->profile_photo_path)) {
            if (str_starts_with($this->profile_photo_path, 'http')) {
                return $this->profile_photo_path;
            }

            if (file_exists(public_path($this->profile_photo_path))) {
                return asset($this->profile_photo_path);
            }
        }

        return $this->gender === 'female'
            ? asset('front/uploads/avatar-female.svg')
            : asset('front/uploads/avatar-male.svg');
    }

    public function scopePublicVisible(Builder $query): Builder
    {
        return $query->where('is_public', true);
    }
}
