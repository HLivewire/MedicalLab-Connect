<?php

namespace App\Livewire\Employer;

use App\Enums\EmploymentType;
use App\Enums\JobApprovalStatus;
use App\Enums\JobStatus;
use App\Enums\LabCadre;
use App\Models\JobVacancy;
use App\Support\CachedTaxonomy;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.dashboard')]
#[Title('Manage Job Vacancies')]
class VacancyManager extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';

    public string $statusFilter = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $title = '';

    public ?int $specialization_id = null;

    public ?string $cadre_required = null;

    public string $employment_type = 'full_time';

    public ?int $region_id = null;

    public string $description = '';

    public string $requirements = '';

    public int $min_experience_years = 1;

    public ?float $salary_min = null;

    public ?float $salary_max = null;

    public bool $show_salary = true;

    public bool $require_active_license = true;

    public string $application_deadline = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function createNew(): void
    {
        $this->reset([
            'editingId', 'title', 'specialization_id', 'cadre_required', 'description',
            'requirements', 'salary_min', 'salary_max',
        ]);
        $this->employment_type = EmploymentType::FullTime->value;
        $this->min_experience_years = 1;
        $this->show_salary = true;
        $this->require_active_license = true;
        $this->application_deadline = now()->addDays(21)->format('Y-m-d');
        $this->region_id = auth()->user()->institution?->region_id;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $inst = auth()->user()->institution()->firstOrFail();
        $job = $inst->jobVacancies()->where('id', $id)->firstOrFail();

        $this->editingId = $job->id;
        $this->title = $job->title;
        $this->specialization_id = $job->specialization_id;
        $this->cadre_required = $job->cadre_required?->value;
        $this->employment_type = $job->employment_type->value;
        $this->region_id = $job->region_id;
        $this->description = $job->description;
        $this->requirements = $job->requirements;
        $this->min_experience_years = (int) $job->min_experience_years;
        $this->salary_min = $job->salary_min !== null ? (float) $job->salary_min : null;
        $this->salary_max = $job->salary_max !== null ? (float) $job->salary_max : null;
        $this->show_salary = (bool) $job->show_salary;
        $this->require_active_license = (bool) $job->require_active_license;
        $this->application_deadline = $job->application_deadline?->format('Y-m-d') ?? '';
        $this->showForm = true;
    }

    public function save(): void
    {
        $inst = auth()->user()->institution()->firstOrFail();

        if (! $inst->isVerified()) {
            $this->dispatch('notify', type: 'error', message: 'Your institution must be verified before posting vacancies.');

            return;
        }

        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'specialization_id' => ['nullable', 'exists:specializations,id'],
            'cadre_required' => ['nullable', Rule::in(array_column(LabCadre::cases(), 'value'))],
            'employment_type' => ['required', Rule::in(array_column(EmploymentType::cases(), 'value'))],
            'region_id' => ['required', 'exists:regions,id'],
            'description' => ['required', 'string', 'min:30'],
            'requirements' => ['required', 'string', 'min:15'],
            'min_experience_years' => ['required', 'integer', 'min:0', 'max:40'],
            'salary_min' => ['nullable', 'numeric', 'min:0'],
            'salary_max' => ['nullable', 'numeric', 'gte:salary_min'],
            'application_deadline' => ['required', 'date', 'after:today'],
        ]);

        $payload = [
            'title' => $this->title,
            'specialization_id' => $this->specialization_id,
            'cadre_required' => $this->cadre_required,
            'employment_type' => $this->employment_type,
            'region_id' => $this->region_id,
            'description' => $this->description,
            'requirements' => $this->requirements,
            'min_experience_years' => $this->min_experience_years,
            'salary_min' => $this->salary_min,
            'salary_max' => $this->salary_max,
            'show_salary' => $this->show_salary,
            'require_active_license' => $this->require_active_license,
            'application_deadline' => $this->application_deadline,
        ];

        if ($this->editingId) {
            $job = $inst->jobVacancies()->where('id', $this->editingId)->firstOrFail();
            // If previously rejected, editing resubmits it for review cleanly
            if ($job->approval_status === JobApprovalStatus::Rejected) {
                $payload['approval_status'] = JobApprovalStatus::Pending;
                $payload['rejection_reason'] = null;
            }
            $job->update($payload);
            $msg = $job->approval_status === JobApprovalStatus::Pending
                ? 'Vacancy updated and resubmitted for approval.'
                : 'Vacancy updated.';
        } else {
            JobVacancy::create(array_merge($payload, [
                'institution_id' => $inst->id,
                'slug' => Str::slug($this->title).'-'.Str::lower(Str::random(5)),
                'approval_status' => JobApprovalStatus::Pending,
                'status' => JobStatus::Open,
            ]));
            $msg = 'Vacancy submitted for approval!';
        }

        Cache::forget('admin_nav_badges');
        Cache::forget('home_public_stats');
        $this->showForm = false;
        $this->dispatch('notify', message: $msg);
    }

    public function toggleStatus(int $id): void
    {
        $inst = auth()->user()->institution()->firstOrFail();
        $job = $inst->jobVacancies()->where('id', $id)->firstOrFail();
        $job->update(['status' => $job->status === JobStatus::Open ? JobStatus::Closed : JobStatus::Open]);
        Cache::forget('home_public_stats');
        $this->dispatch('notify', message: 'Vacancy status updated.');
    }

    public function deleteVacancy(int $id): void
    {
        $inst = auth()->user()->institution()->firstOrFail();
        $job = $inst->jobVacancies()->where('id', $id)->firstOrFail();
        $job->delete();
        Cache::forget('admin_nav_badges');
        Cache::forget('home_public_stats');
        $this->dispatch('notify', message: 'Vacancy deleted.');
    }

    public function render(): View
    {
        $institution = auth()->user()->institution()->firstOrFail();
        $term = trim($this->search);

        $vacancies = $institution->jobVacancies()
            ->with(['region:id,name', 'specialization:id,name'])
            ->withCount('applications')
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($term !== '', fn ($q) => $q->where('title', 'like', '%'.$term.'%'))
            ->latest()
            ->paginate(10);

        $regions = CachedTaxonomy::regions();
        $specializations = CachedTaxonomy::specializations();

        return view('livewire.employer.vacancy-manager', compact('institution', 'vacancies', 'regions', 'specializations'));
    }
}
