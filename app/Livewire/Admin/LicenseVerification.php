<?php

namespace App\Livewire\Admin;

use App\Enums\AccountStatus;
use App\Enums\LicenseStatus;
use App\Enums\VerificationStatus;
use App\Models\ProfessionalDocument;
use App\Models\ProfessionalLicense;
use App\Notifications\VerificationStatusNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.dashboard')]
#[Title('Licence & Document Verification')]
class LicenseVerification extends Component
{
    use WithPagination;

    public string $tab = 'licenses';

    public string $statusFilter = '';

    public string $rejectionReason = '';

    public ?int $rejectingLicenseId = null;

    public function approveLicense(int $id): void
    {
        $license = ProfessionalLicense::with('professionalProfile.user')->findOrFail($id);
        $isExpired = $license->expiry_date !== null && $license->expiry_date->isPast();

        DB::transaction(function () use ($license, $isExpired): void {
            $license->update([
                'status' => $isExpired ? LicenseStatus::Expired : LicenseStatus::Active,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);

            if (! $isExpired) {
                $license->professionalProfile?->update(['is_verified' => true]);
                $license->professionalProfile?->documents()
                    ->where('verification_status', VerificationStatus::Pending)
                    ->update([
                        'verification_status' => VerificationStatus::Verified,
                        'verified_by' => auth()->id(),
                        'verified_at' => now(),
                    ]);
                $license->professionalProfile?->user?->update(['status' => AccountStatus::Active]);
            }
        });

        Cache::forget('admin_nav_badges');
        Cache::forget('home_public_stats');

        if ($user = $license->professionalProfile?->user) {
            $user->notify(new VerificationStatusNotification(
                'Professional Licence Verified',
                "Your HLPC licence ({$license->registration_number}) has been verified and marked as {$license->status->label()}.",
                route('professional.licenses'),
                'ok'
            ));
        }

        $this->dispatch('notify', message: 'Licence verified and professional notified.');
    }

    public function startReject(int $id): void
    {
        $this->rejectingLicenseId = $id;
        $this->rejectionReason = '';
    }

    public function rejectLicense(): void
    {
        $this->validate(['rejectionReason' => ['required', 'string', 'min:5', 'max:500']]);

        $license = ProfessionalLicense::with('professionalProfile.user')->findOrFail($this->rejectingLicenseId);
        $license->update([
            'status' => LicenseStatus::Rejected,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'rejection_reason' => $this->rejectionReason,
        ]);

        if (! $license->professionalProfile?->hasActiveLicense()) {
            $license->professionalProfile?->update(['is_verified' => false]);
        }

        if ($user = $license->professionalProfile?->user) {
            $user->notify(new VerificationStatusNotification(
                'Professional Licence Rejected',
                "Your licence ({$license->registration_number}) was rejected. Reason: {$this->rejectionReason}",
                route('professional.licenses'),
                'er'
            ));
        }

        $this->rejectingLicenseId = null;
        $this->rejectionReason = '';
        $this->dispatch('notify', message: 'Licence rejected and professional notified.');
    }

    public function markExpired(int $id): void
    {
        $license = ProfessionalLicense::with('professionalProfile.user')->findOrFail($id);
        $license->update(['status' => LicenseStatus::Expired]);
        $license->professionalProfile?->update(['is_verified' => false]);
        $this->dispatch('notify', message: 'Licence marked as expired.');
    }

    public function verifyDocument(int $id, string $decision): void
    {
        $doc = ProfessionalDocument::with('professionalProfile.user')->findOrFail($id);
        $status = $decision === 'verified' ? VerificationStatus::Verified : VerificationStatus::Rejected;

        $doc->update([
            'verification_status' => $status,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        if ($user = $doc->professionalProfile?->user) {
            $user->notify(new VerificationStatusNotification(
                'Document Verification Update',
                "Your uploaded document \"{$doc->title}\" is now {$status->label()}.",
                route('professional.documents'),
                $status->badgeClass()
            ));
        }

        $this->dispatch('notify', message: "Document marked as {$status->label()}.");
    }

    public function render(): View
    {
        $licenses = ProfessionalLicense::query()
            ->with(['professionalProfile.user', 'professionalProfile.region'])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->latest()
            ->paginate(12, ['*'], 'licPage');

        $documents = ProfessionalDocument::query()
            ->with(['professionalProfile.user'])
            ->latest()
            ->paginate(12, ['*'], 'docPage');

        return view('livewire.admin.license-verification', compact('licenses', 'documents'));
    }
}
