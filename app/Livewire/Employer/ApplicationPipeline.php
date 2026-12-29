<?php

namespace App\Livewire\Employer;

use App\Enums\ApplicationStatus;
use App\Models\ApplicationStatusHistory;
use App\Models\JobApplication;
use App\Notifications\ApplicationStatusChangedNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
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

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';

    public string $vacancyFilter = '';

    public string $statusFilter = '';

    public ?int $selectedApplicationId = null;

    public string $newStatus = 'under_review';

    public string $statusNote = '';

    // Inline CV Preview Modal state
    public ?string $previewUrl = null;

    public ?string $previewDownloadUrl = null;

    public string $previewTitle = '';

    public bool $previewIsImage = false;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedVacancyFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function previewCv(int $applicationId): void
    {
        $inst = auth()->user()->institution()->firstOrFail();
        $app = JobApplication::query()
            ->with(['professionalProfile.user:id,name', 'cvDocument'])
            ->where('id', $applicationId)
            ->whereHas('jobVacancy', fn ($q) => $q->where('institution_id', $inst->id))
            ->firstOrFail();

        if (! $app->cvDocument) {
            $this->dispatch('notify', type: 'error', message: 'No CV document attached to this application.');

            return;
        }

        $doc = $app->cvDocument;
        $ext = strtolower(pathinfo($doc->file_path, PATHINFO_EXTENSION));
        $this->previewTitle = ($app->professionalProfile?->user?->name ?? 'Candidate').' — '.$doc->title;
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

        DB::transaction(function () use ($app, $fromStatus, $toStatus): void {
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
        });

        if ($candidate = $app->professionalProfile?->user) {
            $candidate->notify(new ApplicationStatusChangedNotification($app, $this->statusNote ?: null));
        }

        $this->selectedApplicationId = null;
        $this->dispatch('notify', message: 'Candidate status updated and applicant notified.');
    }

    public function render(): View
    {
        $institution = auth()->user()->institution()->firstOrFail();
        $vacancies = $institution->jobVacancies()->select(['id', 'title'])->orderBy('title')->get();
        $term = trim($this->search);

        $applications = JobApplication::query()
            ->with(['jobVacancy:id,institution_id,title', 'professionalProfile.user:id,name,email', 'professionalProfile.region:id,name', 'professionalProfile.latestLicense', 'cvDocument'])
            ->whereHas('jobVacancy', fn ($q) => $q->where('institution_id', $institution->id))
            ->when($this->vacancyFilter !== '', fn ($q) => $q->where('job_vacancy_id', $this->vacancyFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($term !== '', function ($q) use ($term): void {
                $q->where(function ($sub) use ($term): void {
                    $sub->whereHas('professionalProfile.user', fn ($u) => $u->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%'))
                        ->orWhereHas('jobVacancy', fn ($v) => $v->where('title', 'like', '%'.$term.'%'));
                });
            })
            ->latest('applied_at')
            ->paginate(12);

        $selectedApplication = $this->selectedApplicationId
            ? JobApplication::with(['jobVacancy:id,title', 'professionalProfile.user:id,name,email', 'cvDocument'])
                ->where('id', $this->selectedApplicationId)
                ->whereHas('jobVacancy', fn ($q) => $q->where('institution_id', $institution->id))
                ->first()
            : null;

        return view('livewire.employer.application-pipeline', compact('vacancies', 'applications', 'selectedApplication'));
    }
}
