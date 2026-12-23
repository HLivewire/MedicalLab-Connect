<?php

namespace App\Livewire\Front;

use App\Enums\EmploymentType;
use App\Models\JobVacancy;
use App\Support\CachedTaxonomy;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.front')]
#[Title('Medical Laboratory Job Marketplace')]
class JobBoard extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    #[Url]
    public string $search = '';

    #[Url]
    public string $region = '';

    #[Url]
    public string $specialization = '';

    #[Url]
    public string $type = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $jobs = JobVacancy::query()
            ->select([
                'id',
                'institution_id',
                'region_id',
                'specialization_id',
                'title',
                'slug',
                'employment_type',
                'description',
                'application_deadline',
                'created_at',
            ])
            ->with([
                'institution:id,name,slug',
                'region:id,name',
                'specialization:id,name',
            ])
            ->published()
            ->when($this->search !== '', function ($q): void {
                $q->where(function ($sub): void {
                    $sub->where('title', 'like', '%'.$this->search.'%')
                        ->orWhere('description', 'like', '%'.$this->search.'%')
                        ->orWhereHas('institution', fn ($i) => $i->where('name', 'like', '%'.$this->search.'%'));
                });
            })
            ->when($this->region !== '', fn ($q) => $q->where('region_id', $this->region))
            ->when($this->specialization !== '', fn ($q) => $q->where('specialization_id', $this->specialization))
            ->when($this->type !== '', fn ($q) => $q->where('employment_type', $this->type))
            ->latest()
            ->paginate(9);

        $regions = CachedTaxonomy::regions();
        $specializations = CachedTaxonomy::specializations();
        $types = EmploymentType::cases();

        return view('livewire.front.job-board', compact('jobs', 'regions', 'specializations', 'types'));
    }
}
