<?php

namespace App\Livewire\Admin;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

#[Layout('layouts.dashboard')]
#[Title('Audit Logs')]
class AuditLogViewer extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $logs = Activity::query()
            ->with('causer')
            ->when($this->search !== '', function ($q): void {
                $q->where('description', 'like', '%'.$this->search.'%')
                    ->orWhere('subject_type', 'like', '%'.$this->search.'%')
                    ->orWhereHas('causer', fn ($u) => $u->where('name', 'like', '%'.$this->search.'%'));
            })
            ->latest()
            ->paginate(20);

        return view('livewire.admin.audit-log-viewer', compact('logs'));
    }
}
