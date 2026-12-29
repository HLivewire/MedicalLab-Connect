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

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $term = trim($this->search);

        $logs = Activity::query()
            ->with('causer')
            ->when($term !== '', function ($q) use ($term): void {
                $q->where(function ($sub) use ($term): void {
                    $sub->where('description', 'like', '%'.$term.'%')
                        ->orWhere('subject_type', 'like', '%'.$term.'%')
                        ->orWhereHas('causer', fn ($u) => $u->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%'));
                });
            })
            ->latest()
            ->paginate(20);

        return view('livewire.admin.audit-log-viewer', compact('logs'));
    }
}
