<?php

namespace App\Livewire\Professional;

use App\Enums\ApplicationStatus;
use App\Models\ApplicationStatusHistory;
use App\Models\JobApplication;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.dashboard')]
#[Title('My Job Applications')]
class MyApplications extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $statusFilter = '';

    public string $search = '';

    public ?int $viewingId = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function viewDetails(int $applicationId): void
    {
        $this->viewingId = $applicationId;
    }

    public function closeDetails(): void
    {
        $this->viewingId = null;
    }

    public function withdraw(int $applicationId): void
    {
        $profile = auth()->user()->professionalProfile()->firstOrFail();
        $app = $profile->jobApplications()->where('id', $applicationId)->firstOrFail();

        if (in_array($app->status, [ApplicationStatus::Hired, ApplicationStatus::Withdrawn], true)) {
            return;
        }

        $previous = $app->status;

        DB::transaction(function () use ($app, $previous): void {
            $app->update(['status' => ApplicationStatus::Withdrawn]);

            ApplicationStatusHistory::create([
                'job_application_id' => $app->id,
                'from_status' => $previous,
                'to_status' => ApplicationStatus::Withdrawn,
                'changed_by' => auth()->id(),
                'note' => 'Application withdrawn by candidate.',
                'created_at' => now(),
            ]);
        });

        $this->dispatch('notify', message: 'Application withdrawn.');
    }

    public function render(): View
    {
        $profile = auth()->user()->professionalProfile()->firstOrFail();
        $term = trim($this->search);

        $applications = $profile->jobApplications()
            ->with(['jobVacancy.institution', 'jobVacancy.region', 'statusHistories'])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($term !== '', function ($q) use ($term): void {
                $q->where(function ($sub) use ($term): void {
                    $sub->whereHas('jobVacancy', fn ($v) => $v->where('title', 'like', '%'.$term.'%'))
                        ->orWhereHas('jobVacancy.institution', fn ($i) => $i->where('name', 'like', '%'.$term.'%'));
                });
            })
            ->latest('applied_at')
            ->paginate(10);

        $viewingApplication = $this->viewingId
            ? JobApplication::with(['jobVacancy.institution', 'jobVacancy.region', 'statusHistories', 'cvDocument'])
                ->where('id', $this->viewingId)
                ->where('professional_profile_id', $profile->id)
                ->first()
            : null;

        return view('livewire.professional.my-applications', compact('applications', 'viewingApplication'));
    }
}
