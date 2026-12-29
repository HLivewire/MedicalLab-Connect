<?php

namespace App\Livewire\Professional;

use App\Enums\DocumentType;
use App\Enums\VerificationStatus;
use App\Models\ProfessionalDocument;
use App\Services\PrivateStorageService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.dashboard')]
#[Title('CVs & Academic Certificates')]
class DocumentsManager extends Component
{
    use WithFileUploads;

    public string $type = 'cv';

    public string $title = '';

    public mixed $file = null;

    // Inline Preview Modal state
    public ?string $previewUrl = null;

    public ?string $previewDownloadUrl = null;

    public string $previewTitle = '';

    public bool $previewIsImage = false;

    public function previewDocument(int $id): void
    {
        $profile = auth()->user()->professionalProfile()->firstOrFail();
        $doc = $profile->documents()->where('id', $id)->firstOrFail();
        $ext = strtolower(pathinfo($doc->file_path, PATHINFO_EXTENSION));

        $this->previewTitle = $doc->title.' ('.$doc->original_name.')';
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

    public function upload(PrivateStorageService $storage): void
    {
        $profile = auth()->user()->professionalProfile()->firstOrFail();

        $this->validate([
            'type' => ['required', Rule::in(array_column(DocumentType::cases(), 'value'))],
            'title' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:6144'],
        ]);

        $stored = $storage->store($this->file, 'private/professional-docs/'.$profile->id);

        ProfessionalDocument::create([
            'professional_profile_id' => $profile->id,
            'type' => $this->type,
            'title' => $this->title,
            'original_name' => $stored['original_name'],
            'disk' => $stored['disk'],
            'file_path' => $stored['path'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['size'],
            'verification_status' => VerificationStatus::Pending,
        ]);

        Cache::forget('admin_nav_badges');
        $this->reset(['title', 'file']);
        $this->dispatch('notify', message: 'Document uploaded securely to private storage.');
    }

    public function deleteDocument(int $id, PrivateStorageService $storage): void
    {
        $profile = auth()->user()->professionalProfile()->firstOrFail();
        $doc = $profile->documents()->where('id', $id)->firstOrFail();
        $storage->delete($doc->file_path, $doc->disk);
        $doc->delete();

        $this->dispatch('notify', message: 'Document deleted.');
    }

    public function render(): View
    {
        $documents = auth()->user()->professionalProfile()->firstOrFail()->documents()->latest()->get();

        return view('livewire.professional.documents-manager', compact('documents'));
    }
}
