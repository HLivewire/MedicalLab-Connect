<?php

namespace App\Livewire\Front;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentType;
use App\Enums\VerificationStatus;
use App\Models\ApplicationStatusHistory;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\ProfessionalDocument;
use App\Notifications\JobApplicationReceivedNotification;
use App\Services\PrivateStorageService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.front')]
class JobShow extends Component
{
    use WithFileUploads;

    public JobVacancy $vacancy;

    public ?int $cv_document_id = null;

    public mixed $new_cv_file = null;

    public string $cover_letter = '';

    public bool $hasApplied = false;

    public function mount(string $slug): void
    {
        $this->vacancy = JobVacancy::query()
            ->with(['institution.region', 'region', 'specialization'])
            ->where('slug', $slug)
            ->firstOrFail();

        if (! $this->vacancy->isAcceptingApplications() && ! auth()->user()?->isAdmin() && auth()->user()?->institution?->id !== $this->vacancy->institution_id) {
            abort(404);
        }

        $this->vacancy->increment('views_count');

        if (auth()->check() && auth()->user()->isProfessional()) {
            $profile = auth()->user()->professionalProfile;
            if ($profile) {
                $this->hasApplied = JobApplication::query()
                    ->where('job_vacancy_id', $this->vacancy->id)
                    ->where('professional_profile_id', $profile->id)
                    ->exists();
                $this->cv_document_id = $profile->documents()->where('type', DocumentType::Cv)->latest()->value('id');
            }
        }
    }

    public function apply(PrivateStorageService $storage): void
    {
        $user = auth()->user();
        if (! $user || ! $user->isProfessional() || ! $user->professionalProfile) {
            return;
        }

        if (! $user->isAccountApproved()) {
            session()->flash('error', 'Your uploaded documents are still pending approval. You can apply for vacancies once approved.');

            return;
        }

        if (! $this->vacancy->isAcceptingApplications()) {
            session()->flash('error', 'This vacancy is no longer accepting applications.');

            return;
        }

        $profile = $user->professionalProfile;

        if ($this->hasApplied) {
            return;
        }

        $this->validate([
            'cv_document_id' => ['nullable', 'exists:professional_documents,id'],
            'new_cv_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'cover_letter' => ['required', 'string', 'min:20', 'max:3000'],
        ]);

        $cvId = $this->cv_document_id;
        if ($this->new_cv_file) {
            $stored = $storage->store($this->new_cv_file, 'private/professional-docs/'.$profile->id);
            $doc = ProfessionalDocument::create([
                'professional_profile_id' => $profile->id,
                'type' => DocumentType::Cv,
                'title' => 'CV — '.$this->vacancy->title,
                'original_name' => $stored['original_name'],
                'disk' => $stored['disk'],
                'file_path' => $stored['path'],
                'mime_type' => $stored['mime_type'],
                'file_size' => $stored['size'],
                'verification_status' => VerificationStatus::Pending,
            ]);
            $cvId = $doc->id;
        }

        $application = JobApplication::create([
            'job_vacancy_id' => $this->vacancy->id,
            'professional_profile_id' => $profile->id,
            'cv_document_id' => $cvId,
            'cover_letter' => $this->cover_letter,
            'status' => ApplicationStatus::Submitted,
            'applied_at' => now(),
        ]);

        ApplicationStatusHistory::create([
            'job_application_id' => $application->id,
            'from_status' => null,
            'to_status' => ApplicationStatus::Submitted,
            'changed_by' => $user->id,
            'note' => 'Application submitted online.',
            'created_at' => now(),
        ]);

        if ($employerUser = $this->vacancy->institution?->user) {
            $employerUser->notify(new JobApplicationReceivedNotification($application));
        }

        $this->hasApplied = true;
        $this->reset(['cover_letter', 'new_cv_file']);
        session()->flash('success', 'Your application has been submitted! You can track status updates in your dashboard.');
    }

    public function render(): View
    {
        $cvDocuments = auth()->check() && auth()->user()->isProfessional() && auth()->user()->professionalProfile
            ? auth()->user()->professionalProfile->documents()->where('type', DocumentType::Cv)->get()
            : collect();

        return view('livewire.front.job-show', compact('cvDocuments'))
            ->title($this->vacancy->title);
    }
}
