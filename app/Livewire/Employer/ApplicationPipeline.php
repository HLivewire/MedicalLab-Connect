<?php

namespace App\Livewire\Employer;

use App\Enums\ApplicationStatus;
use App\Models\ApplicationStatusHistory;
use App\Models\JobApplication;
use App\Notifications\ApplicationStatusChangedNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.dashboard')]
#[Title('Applications & Candidate Pipeline')]
class ApplicationPipeline extends Component
{
    use WithPagination;

    public string $vacancyFilter = '';

    public string $statusFilter = '';

    public ?int $selectedApplicationId = null;

    public string $newStatus = 'under_review';

    public string $statusNote = '';

    public function openStatusModal(int $applicationId): void
    {
        $inst = auth()->user()->institution()->firstOrFail();
        $app = JobApplication::query()
            ->where('id', $applicationId)
            ->whereHas('jobVacancy', fn ($q) => $q->where('institution_id', $inst->id))
            ->firstOrFail();

        $this->selectedApplicationId = $app->id;
        $this->newStatus = $app->status->value;
        $this->statusNote = (string) $app->employer_notes;
    }

    public function updateStatus(): void
    {
        $this->validate([
            'newStatus' => ['required', Rule::in(array_column(ApplicationStatus::cases(), 'value'))],
            'statusNote' => ['nullable', 'string', 'max:1000'],
        ]);

        $inst = auth()->user()->institution()->firstOrFail();
        $app = JobApplication::query()
            ->with(['jobVacancy', 'professionalProfile.user'])
            ->where('id', $this->selectedApplicationId)
            ->whereHas('jobVacancy', fn ($q) => $q->where('institution_id', $inst->id))
            ->firstOrFail();

        $fromStatus = $app->status;
        $toStatus = ApplicationStatus::from($this->newStatus);

        $app->update([
            'status' => $toStatus,
            'employer_notes' => $this->statusNote ?: null,
        ]);

        ApplicationStatusHistory::create([
            'job_application_id' => $app->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'changed_by' => auth()->id(),
            'note' => $this->statusNote ?: null,
            'created_at' => now(),
        ]);

        if ($candidate = $app->professionalProfile?->user) {
            $candidate->notify(new ApplicationStatusChangedNotification($app, $this->statusNote ?: null));
        }

        $this->selectedApplicationId = null;
        $this->dispatch('notify', message: 'Candidate status updated and applicant notified.');
    }

    public function render(): View
    {
        $institution = auth()->user()->institution()->firstOrFail();
        $vacancies = $institution->jobVacancies()->orderBy('title')->get();

        $applications = JobApplication::query()
            ->with(['jobVacancy', 'professionalProfile.user', 'professionalProfile.region', 'professionalProfile.latestLicense', 'cvDocument'])
            ->whereHas('jobVacancy', fn ($q) => $q->where('institution_id', $institution->id))
            ->when($this->vacancyFilter !== '', fn ($q) => $q->where('job_vacancy_id', $this->vacancyFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->latest('applied_at')
            ->paginate(12);

        return view('livewire.employer.application-pipeline', compact('vacancies', 'applications'));
    }
}
