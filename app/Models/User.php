<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\LicenseStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, LogsActivity, Notifiable, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'status',
        'email_verified_at',
        'last_login_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => AccountStatus::class,
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'phone', 'role', 'status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function professionalProfile(): HasOne
    {
        return $this->hasOne(ProfessionalProfile::class);
    }

    public function institution(): HasOne
    {
        return $this->hasOne(Institution::class);
    }

    public function blogPosts(): HasMany
    {
        return $this->hasMany(BlogPost::class, 'author_id');
    }

    public function blogComments(): HasMany
    {
        return $this->hasMany(BlogComment::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'reporter_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin || $this->hasRole('admin');
    }

    public function isEmployer(): bool
    {
        return $this->role === UserRole::Employer || $this->hasRole('employer');
    }

    public function isProfessional(): bool
    {
        return $this->role === UserRole::Professional || $this->hasRole('professional');
    }

    public function isAccountApproved(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->status !== AccountStatus::Active) {
            return false;
        }

        if ($this->isProfessional()) {
            return (bool) $this->professionalProfile?->is_verified;
        }

        if ($this->isEmployer()) {
            return $this->institution?->verification_status === VerificationStatus::Verified;
        }

        return false;
    }

    public function hasExpiredLicense(): bool
    {
        if (! $this->isProfessional() || $this->isAccountApproved()) {
            return false;
        }

        $profile = $this->professionalProfile;
        if (! $profile) {
            return false;
        }

        return $profile->licenses()->where('status', LicenseStatus::Expired)->exists();
    }

    public function hasPendingLicenseRenewal(): bool
    {
        if (! $this->hasExpiredLicense()) {
            return false;
        }

        $profile = $this->professionalProfile;
        $latestExpired = $profile?->licenses()->where('status', LicenseStatus::Expired)->latest('id')->first();
        if (! $latestExpired) {
            return false;
        }

        return $profile->licenses()
            ->where('status', LicenseStatus::PendingVerification)
            ->where('id', '>', $latestExpired->id)
            ->exists();
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $first = mb_substr($parts[0] ?? 'U', 0, 1);
        $second = mb_substr($parts[1] ?? '', 0, 1);

        return strtoupper($first.$second) ?: 'U';
    }
}
