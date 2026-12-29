<?php

namespace App\Livewire\Admin;

use App\Models\JobApplication;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.dashboard')]
#[Title('Applications Monitor')]
class ApplicationsMonitor extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $statusFilter = '';

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $term = trim($this->search);

        $applications = JobApplication::query()
            ->with(['jobVacancy.institution', 'professionalProfile.user', 'professionalProfile.latestLicense'])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($term !== '', function ($q) use ($term): void {
                $q->where(function ($sub) use ($term): void {
                    $sub->whereHas('jobVacancy', fn ($v) => $v->where('title', 'like', '%'.$term.'%'))
                        ->orWhereHas('jobVacancy.institution', fn ($i) => $i->where('name', 'like', '%'.$term.'%'))
                        ->orWhereHas('professionalProfile.user', fn ($u) => $u->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%'));
                });
            })
            ->latest('applied_at')
            ->paginate(15);

        return view('livewire.admin.applications-monitor', compact('applications'));
    }
}
