<?php

namespace App\Models;

use App\Enums\EmploymentType;
use App\Enums\JobApprovalStatus;
use App\Enums\JobStatus;
use App\Enums\LabCadre;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class JobVacancy extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $fillable = [
        'institution_id',
        'title',
        'slug',
        'specialization_id',
        'cadre_required',
        'employment_type',
        'region_id',
        'district_id',
        'description',
        'requirements',
        'min_experience_years',
        'salary_min',
        'salary_max',
        'salary_currency',
        'show_salary',
        'require_active_license',
        'application_deadline',
        'approval_status',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'status',
        'views_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cadre_required' => LabCadre::class,
            'employment_type' => EmploymentType::class,
            'approval_status' => JobApprovalStatus::class,
            'status' => JobStatus::class,
            'min_experience_years' => 'integer',
            'salary_min' => 'decimal:2',
            'salary_max' => 'decimal:2',
            'show_salary' => 'boolean',
            'require_active_license' => 'boolean',
            'application_deadline' => 'date',
            'approved_at' => 'datetime',
            'views_count' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'approval_status', 'status', 'application_deadline', 'rejection_reason'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function specialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class)->latest('applied_at');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('approval_status', JobApprovalStatus::Approved)
            ->where('status', JobStatus::Open)
            ->whereDate('application_deadline', '>=', today());
    }

    public function isAcceptingApplications(): bool
    {
        return $this->approval_status === JobApprovalStatus::Approved
            && $this->status === JobStatus::Open
            && $this->application_deadline !== null
            && ! $this->application_deadline->isPast();
    }

    public function formattedSalary(): string
    {
        if (! $this->show_salary || ($this->salary_min === null && $this->salary_max === null)) {
            return 'Competitive / Negotiable';
        }

        $currency = $this->salary_currency ?: 'TZS';
        if ($this->salary_min !== null && $this->salary_max !== null) {
            return sprintf('%s %s - %s', $currency, number_format((float) $this->salary_min), number_format((float) $this->salary_max));
        }

        $amount = $this->salary_min ?? $this->salary_max;

        return sprintf('%s %s', $currency, number_format((float) $amount));
    }
}
