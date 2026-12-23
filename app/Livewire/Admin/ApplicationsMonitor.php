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

    public string $statusFilter = '';

    public string $search = '';

    public function render(): View
    {
        $applications = JobApplication::query()
            ->with(['jobVacancy.institution', 'professionalProfile.user', 'professionalProfile.latestLicense'])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->search !== '', function ($q): void {
                $q->whereHas('jobVacancy', fn ($v) => $v->where('title', 'like', '%'.$this->search.'%'))
                    ->orWhereHas('professionalProfile.user', fn ($u) => $u->where('name', 'like', '%'.$this->search.'%'));
            })
            ->latest('applied_at')
            ->paginate(15);

        return view('livewire.admin.applications-monitor', compact('applications'));
    }
}
