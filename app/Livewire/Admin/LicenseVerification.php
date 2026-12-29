<?php

namespace App\Livewire\Admin;

use App\Enums\AccountStatus;
use App\Enums\LicenseStatus;
use App\Enums\VerificationStatus;
use App\Mail\AccountVerificationDecisionMail;
use App\Models\ProfessionalDocument;
use App\Models\ProfessionalLicense;
use App\Notifications\VerificationStatusNotification;
use App\Services\PrivateStorageService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Layout('layouts.dashboard')]
#[Title('Licence & Document Verification')]
class LicenseVerification extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $tab = 'licenses';

    public string $statusFilter = '';

    public string $search = '';

    public string $rejectionReason = '';

    public ?int $rejectingLicenseId = null;

    // Inline Document Preview Modal state
    public ?string $previewUrl = null;

    public ?string $previewDownloadUrl = null;

    public string $previewTitle = '';

    public bool $previewIsImage = false;

    public function updatedSearch(): void
    {
        $this->resetPage();
        $this->resetPage('docPage');
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTab(): void
    {
        $this->resetPage();
        $this->resetPage('docPage');
    }

    public function previewLicense(int $id): void
    {
        $license = ProfessionalLicense::with('professionalProfile.user')->findOrFail($id);
        if (! filled($license->document_path)) {
            $this->dispatch('notify', type: 'error', message: 'No licence file uploaded for this record.');

            return;
        }

        $ext = strtolower(pathinfo($license->document_path, PATHINFO_EXTENSION));
        $this->previewTitle = ($license->professionalProfile?->user?->name ?? 'Specialist').' — Licence ('.$license->registration_number.')';
        $this->previewDownloadUrl = route('documents.license.download', $license);
        $this->previewUrl = route('documents.license.download', ['license' => $license, 'inline' => 1]);
        $this->previewIsImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
    }

    public function previewDocument(int $id): void
    {
        $doc = ProfessionalDocument::with('professionalProfile.user')->findOrFail($id);
        $ext = strtolower(pathinfo($doc->file_path, PATHINFO_EXTENSION));
        $this->previewTitle = ($doc->professionalProfile?->user?->name ?? 'Specialist').' — '.$doc->title;
        $this->previewDownloadUrl = route('documents.professional.download', $doc);
        $this->previewUrl = route('documents.professional.download', ['document' => $doc, 'inline' => 1]);
        $this->previewIsImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
    }

    public function closePreview(): void
    {
        $this->previewUrl = null;
        $this->previewDownloadUrl = null;
        $this->previewTitle = '';
        $this->previewIsImage = false;
    }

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

            try {
                Mail::to($user->email)->send(new AccountVerificationDecisionMail(
                    recipientName: $user->name,
                    approved: ! $isExpired,
                    headline: $isExpired ? 'Submitted Licence Has Expired' : 'Your Documents Have Been Approved',
                    summary: $isExpired
                        ? 'your submitted licence has passed its expiry date. Please upload a valid renewed licence to activate your account.'
                        : 'your uploaded documents have been approved and your Lab Specialist dashboard is now fully active.',
                    actionUrl: route('professional.dashboard'),
                    actionLabel: 'Go to My Dashboard',
                ));
            } catch (Throwable $e) {
                report($e);
            }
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

        DB::transaction(function () use ($license): void {
            $license->update([
                'status' => LicenseStatus::Rejected,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'rejection_reason' => $this->rejectionReason,
            ]);

            if (! $license->professionalProfile?->hasActiveLicense()) {
                $license->professionalProfile?->update(['is_verified' => false]);
            }
        });

        Cache::forget('admin_nav_badges');
        Cache::forget('home_public_stats');

        if ($user = $license->professionalProfile?->user) {
            $user->notify(new VerificationStatusNotification(
                'Professional Licence Rejected',
                "Your licence ({$license->registration_number}) was rejected. Reason: {$this->rejectionReason}",
                route('professional.licenses'),
                'er'
            ));

            try {
                Mail::to($user->email)->send(new AccountVerificationDecisionMail(
                    recipientName: $user->name,
                    approved: false,
                    headline: 'Document Verification Requires Attention',
                    summary: 'your submitted licence document could not be approved at this time.',
                    reason: $this->rejectionReason,
                    actionUrl: route('contact'),
                    actionLabel: 'Contact Support',
                ));
            } catch (Throwable $e) {
                report($e);
            }
        }

        $this->rejectingLicenseId = null;
        $this->rejectionReason = '';
        $this->dispatch('notify', message: 'Licence rejected and professional notified.');
    }

    public function markExpired(int $id): void
    {
        $license = ProfessionalLicense::with('professionalProfile.user')->findOrFail($id);

        DB::transaction(function () use ($license): void {
            $license->update(['status' => LicenseStatus::Expired]);
            $license->professionalProfile?->update(['is_verified' => false]);
        });

        Cache::forget('admin_nav_badges');
        Cache::forget('home_public_stats');

        if ($user = $license->professionalProfile?->user) {
            $user->notify(new VerificationStatusNotification(
                'Practising Licence Expired',
                "Your licence ({$license->registration_number}) has been marked as expired. Please upload a renewed licence to restore access to all features.",
                route('professional.licenses'),
                'er'
            ));

            try {
                Mail::to($user->email)->send(new AccountVerificationDecisionMail(
                    recipientName: $user->name,
                    approved: false,
                    headline: 'Your Practising Licence Has Expired',
                    summary: "your practising licence ({$license->registration_number}) has been marked as expired. Workspace features are paused until you submit a renewed licence and it is approved.",
                    actionUrl: route('professional.licenses'),
                    actionLabel: 'Renew Licence Now',
                ));
            } catch (Throwable $e) {
                report($e);
            }
        }

        $this->dispatch('notify', message: 'Licence marked as expired and specialist notified to renew.');
    }

    public function deleteLicense(int $id, PrivateStorageService $storage): void
    {
        $license = ProfessionalLicense::with('professionalProfile')->findOrFail($id);

        DB::transaction(function () use ($license, $storage): void {
            $profile = $license->professionalProfile;
            if (filled($license->document_path)) {
                $storage->delete($license->document_path);
            }
            $license->delete();

            if ($profile && ! $profile->hasActiveLicense()) {
                $profile->update(['is_verified' => false]);
            }
        });

        Cache::forget('admin_nav_badges');
        Cache::forget('home_public_stats');
        $this->dispatch('notify', message: 'Licence record deleted.');
    }

    public function deleteDocument(int $id, PrivateStorageService $storage): void
    {
        $doc = ProfessionalDocument::findOrFail($id);
        $storage->delete($doc->file_path, $doc->disk);
        $doc->delete();

        Cache::forget('admin_nav_badges');
        $this->dispatch('notify', message: 'Document deleted.');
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

        Cache::forget('admin_nav_badges');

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
        $term = trim($this->search);

        $licenses = ProfessionalLicense::query()
            ->with([
                'professionalProfile.user:id,name,email,phone,status',
                'professionalProfile.region:id,name',
                'professionalProfile.documents',
                'professionalProfile.licenses:id,professional_profile_id,status,registration_number',
            ])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($term !== '', function ($q) use ($term): void {
                $q->where(function ($sub) use ($term): void {
                    $sub->where('registration_number', 'like', '%'.$term.'%')
                        ->orWhere('license_number', 'like', '%'.$term.'%')
                        ->orWhereHas('professionalProfile.user', fn ($u) => $u->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%'));
                });
            })
            ->latest()
            ->paginate(12);

        // Compute renewal status indicators per profile (New Licence Submitted vs Not Submitted)
        $expiredProfileIds = ProfessionalLicense::where('status', LicenseStatus::Expired)->distinct()->pluck('professional_profile_id');
        $activeAfterExpired = ProfessionalLicense::whereIn('professional_profile_id', $expiredProfileIds)->where('status', LicenseStatus::Active)->distinct()->pluck('professional_profile_id');
        $stillExpiredIds = $expiredProfileIds->diff($activeAfterExpired);
        $renewalSubmittedIds = $stillExpiredIds->isNotEmpty()
            ? ProfessionalLicense::whereIn('professional_profile_id', $stillExpiredIds)
                ->where('status', LicenseStatus::PendingVerification)
                ->distinct()
                ->pluck('professional_profile_id')
                ->all()
            : [];

        $renewalSummary = [
            'submitted' => count($renewalSubmittedIds),
            'not_submitted' => max(0, $stillExpiredIds->count() - count($renewalSubmittedIds)),
        ];

        $documents = ProfessionalDocument::query()
            ->with(['professionalProfile.user:id,name,email'])
            ->when($term !== '', function ($q) use ($term): void {
                $q->where(function ($sub) use ($term): void {
                    $sub->where('title', 'like', '%'.$term.'%')
                        ->orWhere('original_name', 'like', '%'.$term.'%')
                        ->orWhereHas('professionalProfile.user', fn ($u) => $u->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%'));
                });
            })
            ->latest()
            ->paginate(12, ['*'], 'docPage');

        return view('livewire.admin.license-verification', compact('licenses', 'documents', 'renewalSummary'));
    }
}
