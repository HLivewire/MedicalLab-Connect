<?php

namespace App\Livewire\Admin;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Notifications\VerificationStatusNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.dashboard')]
#[Title('Complaints & Support Desk')]
class ComplaintManager extends Component
{
    use WithPagination;

    public string $statusFilter = '';

    public ?int $selectedId = null;

    public string $status = 'investigating';

    public string $resolution_notes = '';

    public function openModal(int $id): void
    {
        $c = Complaint::findOrFail($id);
        $this->selectedId = $c->id;
        $this->status = $c->status->value;
        $this->resolution_notes = (string) $c->resolution_notes;
    }

    public function saveResolution(): void
    {
        $this->validate([
            'status' => ['required', Rule::in(array_column(ComplaintStatus::cases(), 'value'))],
            'resolution_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $c = Complaint::with('reporter')->findOrFail($this->selectedId);
        $newStatus = ComplaintStatus::from($this->status);

        $c->update([
            'status' => $newStatus,
            'assigned_admin_id' => auth()->id(),
            'resolution_notes' => $this->resolution_notes ?: null,
            'resolved_at' => in_array($newStatus, [ComplaintStatus::Resolved, ComplaintStatus::Dismissed], true) ? now() : null,
        ]);

        if ($c->reporter) {
            $c->reporter->notify(new VerificationStatusNotification(
                'Complaint Status Updated',
                "Your complaint \"{$c->title}\" is now {$newStatus->label()}.".($this->resolution_notes ? " Note: {$this->resolution_notes}" : ''),
                route('dashboard.notifications'),
                $newStatus->badgeClass()
            ));
        }

        $this->selectedId = null;
        $this->dispatch('notify', message: 'Complaint updated.');
    }

    public function render(): View
    {
        $complaints = Complaint::query()
            ->with(['reporter', 'assignedAdmin'])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->latest()
            ->paginate(12);

        return view('livewire.admin.complaint-manager', compact('complaints'));
    }
}
