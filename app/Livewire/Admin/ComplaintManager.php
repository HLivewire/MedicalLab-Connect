<?php

namespace App\Livewire\Admin;

use App\Enums\ComplaintStatus;
use App\Mail\ComplaintResponseMail;
use App\Models\Complaint;
use App\Notifications\VerificationStatusNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Layout('layouts.dashboard')]
#[Title('Complaints & Support Desk')]
class ComplaintManager extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $statusFilter = '';

    public string $search = '';

    public ?int $selectedId = null;

    public string $status = 'investigating';

    public string $resolution_notes = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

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

        Cache::forget('admin_nav_badges');

        if ($c->reporter) {
            $c->reporter->notify(new VerificationStatusNotification(
                'Complaint Status Updated',
                "Your complaint \"{$c->title}\" is now {$newStatus->label()}.".($this->resolution_notes ? " Note: {$this->resolution_notes}" : ''),
                route('dashboard.notifications'),
                $newStatus->badgeClass()
            ));
        }

        $targetEmail = $c->reporter?->email ?? $c->reporter_email;
        $targetName = $c->reporter?->name ?? $c->reporter_name ?? 'Valued User';
        if (filled($targetEmail)) {
            try {
                Mail::to($targetEmail)->send(new ComplaintResponseMail(
                    recipientName: $targetName,
                    complaintTitle: $c->title,
                    statusLabel: $newStatus->label(),
                    resolutionNotes: $this->resolution_notes ?: null,
                ));
            } catch (Throwable $e) {
                report($e);
            }
        }

        $this->selectedId = null;
        $this->dispatch('notify', message: 'Complaint updated and email notification sent.');
    }

    public function deleteComplaint(int $id): void
    {
        Complaint::findOrFail($id)->delete();
        Cache::forget('admin_nav_badges');
        $this->dispatch('notify', message: 'Complaint deleted.');
    }

    public function render(): View
    {
        $term = trim($this->search);

        $complaints = Complaint::query()
            ->with(['reporter', 'assignedAdmin'])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($term !== '', function ($q) use ($term): void {
                $q->where(function ($sub) use ($term): void {
                    $sub->where('title', 'like', '%'.$term.'%')
                        ->orWhere('description', 'like', '%'.$term.'%')
                        ->orWhere('reporter_name', 'like', '%'.$term.'%')
                        ->orWhere('reporter_email', 'like', '%'.$term.'%')
                        ->orWhereHas('reporter', fn ($r) => $r->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%'));
                });
            })
            ->latest()
            ->paginate(12);

        return view('livewire.admin.complaint-manager', compact('complaints'));
    }
}
