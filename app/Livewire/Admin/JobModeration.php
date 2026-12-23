<?php

namespace App\Livewire\Admin;

use App\Enums\JobApprovalStatus;
use App\Models\JobVacancy;
use App\Notifications\VerificationStatusNotification;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.dashboard')]
#[Title('Job Advertisement Approvals')]
class JobModeration extends Component
{
    use WithPagination;

    public string $filter = '';

    public ?int $rejectingId = null;

    public string $rejectionReason = '';

    public function approve(int $id): void
    {
        $job = JobVacancy::with('institution.user')->findOrFail($id);
        $job->update([
            'approval_status' => JobApprovalStatus::Approved,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);

        if ($user = $job->institution?->user) {
            $user->notify(new VerificationStatusNotification(
                'Job Vacancy Approved',
                "Your vacancy \"{$job->title}\" has been approved and is now live on the Job Marketplace.",
                route('jobs.show', $job->slug),
                'ok'
            ));
        }

        $this->dispatch('notify', message: 'Job vacancy approved and published.');
    }

    public function startReject(int $id): void
    {
        $this->rejectingId = $id;
        $this->rejectionReason = '';
    }

    public function reject(): void
    {
        $this->validate(['rejectionReason' => ['required', 'string', 'min:5', 'max:500']]);

        $job = JobVacancy::with('institution.user')->findOrFail($this->rejectingId);
        $job->update([
            'approval_status' => JobApprovalStatus::Rejected,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'rejection_reason' => $this->rejectionReason,
        ]);

        if ($user = $job->institution?->user) {
            $user->notify(new VerificationStatusNotification(
                'Job Vacancy Rejected',
                "Your vacancy \"{$job->title}\" was rejected. Reason: {$this->rejectionReason}",
                route('employer.vacancies'),
                'er'
            ));
        }

        $this->rejectingId = null;
        $this->rejectionReason = '';
        $this->dispatch('notify', message: 'Job vacancy rejected.');
    }

    public function render(): View
    {
        $jobs = JobVacancy::query()
            ->with(['institution', 'region', 'specialization'])
            ->withCount('applications')
            ->when($this->filter !== '', fn ($q) => $q->where('approval_status', $this->filter))
            ->latest()
            ->paginate(12);

        return view('livewire.admin.job-moderation', compact('jobs'));
    }
}
