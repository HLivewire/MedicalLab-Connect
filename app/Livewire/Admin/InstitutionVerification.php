<?php

namespace App\Livewire\Admin;

use App\Enums\AccountStatus;
use App\Enums\VerificationStatus;
use App\Mail\AccountVerificationDecisionMail;
use App\Models\Institution;
use App\Models\InstitutionDocument;
use App\Notifications\VerificationStatusNotification;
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
#[Title('Institutions Verification')]
class InstitutionVerification extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $statusFilter = '';

    public string $search = '';

    public ?int $rejectingId = null;

    public string $rejectionReason = '';

    // Inline Document Preview Modal state
    public ?string $previewUrl = null;

    public ?string $previewDownloadUrl = null;

    public string $previewTitle = '';

    public bool $previewIsImage = false;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function previewDocument(int $docId): void
    {
        $doc = InstitutionDocument::with('institution')->findOrFail($docId);
        $ext = strtolower(pathinfo($doc->file_path, PATHINFO_EXTENSION));
        $this->previewTitle = ($doc->institution?->name ?? 'Institution').' — '.$doc->title;
        $this->previewDownloadUrl = route('documents.institution.download', $doc);
        $this->previewUrl = route('documents.institution.download', ['document' => $doc, 'inline' => 1]);
        $this->previewIsImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
    }

    public function closePreview(): void
    {
        $this->previewUrl = null;
        $this->previewDownloadUrl = null;
        $this->previewTitle = '';
        $this->previewIsImage = false;
    }

    public function approve(int $id): void
    {
        $inst = Institution::with('user')->findOrFail($id);

        DB::transaction(function () use ($inst): void {
            $inst->update([
                'verification_status' => VerificationStatus::Verified,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);

            $inst->documents()->update([
                'verification_status' => VerificationStatus::Verified,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);

            $inst->user?->update(['status' => AccountStatus::Active]);
        });

        Cache::forget('admin_nav_badges');
        Cache::forget('home_public_stats');

        if ($inst->user) {
            $inst->user->notify(new VerificationStatusNotification(
                'Institution Verified',
                "{$inst->name} has been verified on Clinical Lab Connect. You can now post laboratory vacancies.",
                route('employer.dashboard'),
                'ok'
            ));

            try {
                Mail::to($inst->user->email)->send(new AccountVerificationDecisionMail(
                    recipientName: $inst->name,
                    approved: true,
                    headline: 'Institution Documents Approved',
                    summary: 'your institution documents have been approved and your Employer dashboard is now fully active. You can now post vacancies and search lab talent.',
                    actionUrl: route('employer.dashboard'),
                    actionLabel: 'Open Employer Dashboard',
                ));
            } catch (Throwable $e) {
                report($e);
            }
        }

        $this->dispatch('notify', message: 'Institution verified successfully.');
    }

    public function startReject(int $id): void
    {
        $this->rejectingId = $id;
        $this->rejectionReason = '';
    }

    public function reject(): void
    {
        $this->validate(['rejectionReason' => ['required', 'string', 'min:5', 'max:500']]);

        $inst = Institution::with('user')->findOrFail($this->rejectingId);

        DB::transaction(function () use ($inst): void {
            $inst->update([
                'verification_status' => VerificationStatus::Rejected,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'rejection_reason' => $this->rejectionReason,
            ]);

            if ($inst->user && $inst->user->status !== AccountStatus::Suspended) {
                $inst->user->update(['status' => AccountStatus::Pending]);
            }
        });

        Cache::forget('admin_nav_badges');
        Cache::forget('home_public_stats');

        if ($inst->user) {
            $inst->user->notify(new VerificationStatusNotification(
                'Institution Verification Rejected',
                "{$inst->name} verification was rejected. Reason: {$this->rejectionReason}",
                route('employer.dashboard'),
                'er'
            ));

            try {
                Mail::to($inst->user->email)->send(new AccountVerificationDecisionMail(
                    recipientName: $inst->name,
                    approved: false,
                    headline: 'Institution Verification Requires Attention',
                    summary: 'your submitted institution documents could not be approved at this time.',
                    reason: $this->rejectionReason,
                    actionUrl: route('contact'),
                    actionLabel: 'Contact Support',
                ));
            } catch (Throwable $e) {
                report($e);
            }
        }

        $this->rejectingId = null;
        $this->rejectionReason = '';
        $this->dispatch('notify', message: 'Institution rejected and notified.');
    }

    public function render(): View
    {
        $term = trim($this->search);

        $institutions = Institution::query()
            ->with(['user:id,name,email,status', 'region:id,name', 'documents'])
            ->withCount('jobVacancies')
            ->when($this->statusFilter !== '', fn ($q) => $q->where('verification_status', $this->statusFilter))
            ->when($term !== '', function ($q) use ($term): void {
                $q->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', '%'.$term.'%')
                        ->orWhere('tin_number', 'like', '%'.$term.'%')
                        ->orWhere('registration_number', 'like', '%'.$term.'%')
                        ->orWhere('contact_email', 'like', '%'.$term.'%');
                });
            })
            ->latest()
            ->paginate(12);

        return view('livewire.admin.institution-verification', compact('institutions'));
    }
}
