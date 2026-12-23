<?php

namespace App\Livewire\Professional;

use App\Enums\ApplicationStatus;
use App\Models\ApplicationStatusHistory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.dashboard')]
#[Title('My Job Applications')]
class MyApplications extends Component
{
    use WithPagination;

    public string $statusFilter = '';

    public function withdraw(int $applicationId): void
    {
        $profile = auth()->user()->professionalProfile()->firstOrFail();
        $app = $profile->jobApplications()->where('id', $applicationId)->firstOrFail();

        if (in_array($app->status, [ApplicationStatus::Hired, ApplicationStatus::Withdrawn], true)) {
            return;
        }

        $previous = $app->status;
        $app->update(['status' => ApplicationStatus::Withdrawn]);

        ApplicationStatusHistory::create([
            'job_application_id' => $app->id,
            'from_status' => $previous,
            'to_status' => ApplicationStatus::Withdrawn,
            'changed_by' => auth()->id(),
            'note' => 'Application withdrawn by candidate.',
            'created_at' => now(),
        ]);

        $this->dispatch('notify', message: 'Application withdrawn.');
    }

    public function render(): View
    {
        $profile = auth()->user()->professionalProfile()->firstOrFail();

        $applications = $profile->jobApplications()
            ->with(['jobVacancy.institution', 'jobVacancy.region', 'statusHistories'])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->paginate(10);

        return view('livewire.professional.my-applications', compact('applications'));
    }
}
