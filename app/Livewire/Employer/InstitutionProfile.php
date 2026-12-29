<?php

namespace App\Livewire\Employer;

use App\Enums\InstitutionType;
use App\Enums\VerificationStatus;
use App\Models\District;
use App\Models\InstitutionDocument;
use App\Services\PrivateStorageService;
use App\Support\CachedTaxonomy;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.dashboard')]
#[Title('Institution Profile & Verification')]
class InstitutionProfile extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $institution_type = 'private_laboratory';

    public string $registration_number = '';

    public string $tin_number = '';

    public ?string $license_start_date = null;

    public ?string $license_expiry_date = null;

    public ?int $region_id = null;

    public ?int $district_id = null;

    public string $address = '';

    public string $website = '';

    public string $contact_email = '';

    public string $contact_phone = '';

    public string $description = '';

    public mixed $logo = null;

    public ?string $currentLogoPath = null;

    // Supporting document upload
    public string $document_type = 'MoH Facility Registration';

    public string $document_title = '';

    public mixed $document_file = null;

    // Inline Document Preview Modal state
    public ?string $previewUrl = null;

    public ?string $previewDownloadUrl = null;

    public string $previewTitle = '';

    public bool $previewIsImage = false;

    public function mount(): void
    {
        $inst = auth()->user()->institution()->firstOrFail();
        $this->name = $inst->name;
        $this->institution_type = $inst->institution_type->value;
        $this->registration_number = (string) $inst->registration_number;
        $this->tin_number = (string) $inst->tin_number;
        $this->license_start_date = $inst->license_start_date?->format('Y-m-d');
        $this->license_expiry_date = $inst->license_expiry_date?->format('Y-m-d');
        $this->region_id = $inst->region_id;
        $this->district_id = $inst->district_id;
        $this->address = (string) $inst->address;
        $this->website = (string) $inst->website;
        $this->contact_email = (string) $inst->contact_email;
        $this->contact_phone = (string) $inst->contact_phone;
        $this->description = (string) $inst->description;
        $this->currentLogoPath = $inst->logo_path;
    }

    public function updatedRegionId(): void
    {
        $this->district_id = null;
    }

    public function removeLogo(): void
    {
        $inst = auth()->user()->institution()->firstOrFail();
        if (filled($inst->logo_path) && str_starts_with($inst->logo_path, 'uploads/institution-logos/')) {
            File::delete(public_path($inst->logo_path));
        }

        $inst->update(['logo_path' => null]);
        $this->logo = null;
        $this->currentLogoPath = null;
        $this->dispatch('notify', message: 'Institution logo removed.');
    }

    public function saveProfile(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'institution_type' => ['required', Rule::in(array_column(InstitutionType::cases(), 'value'))],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'tin_number' => ['required', 'string', 'min:6', 'max:60'],
            'license_start_date' => ['nullable', 'date'],
            'license_expiry_date' => ['nullable', 'date', 'after:license_start_date'],
            'region_id' => ['required', 'exists:regions,id'],
            'district_id' => ['nullable', 'exists:districts,id'],
            'address' => ['required', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'description' => ['required', 'string', 'max:3000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $inst = auth()->user()->institution()->firstOrFail();
        $logoPath = $inst->logo_path;

        if ($this->logo) {
            File::ensureDirectoryExists(public_path('uploads/institution-logos'));
            if (filled($logoPath) && str_starts_with($logoPath, 'uploads/institution-logos/')) {
                File::delete(public_path($logoPath));
            }
            $ext = strtolower($this->logo->getClientOriginalExtension() ?: 'png');
            $filename = 'inst-'.$inst->id.'-'.Str::random(8).'.'.$ext;
            File::copy($this->logo->getRealPath(), public_path('uploads/institution-logos/'.$filename));
            $logoPath = 'uploads/institution-logos/'.$filename;
        }

        $inst->update([
            'name' => $this->name,
            'institution_type' => $this->institution_type,
            'registration_number' => $this->registration_number ?: null,
            'tin_number' => $this->tin_number,
            'license_start_date' => $this->license_start_date ?: null,
            'license_expiry_date' => $this->license_expiry_date ?: null,
            'region_id' => $this->region_id,
            'district_id' => $this->district_id,
            'address' => $this->address,
            'website' => $this->website ?: null,
            'contact_email' => $this->contact_email,
            'contact_phone' => $this->contact_phone,
            'description' => $this->description,
            'logo_path' => $logoPath,
        ]);

        $this->logo = null;
        $this->currentLogoPath = $logoPath;
        $this->dispatch('notify', message: 'Institution profile saved.');
    }

    public function previewDocument(int $id): void
    {
        $inst = auth()->user()->institution()->firstOrFail();
        $doc = $inst->documents()->where('id', $id)->firstOrFail();
        $ext = strtolower(pathinfo($doc->file_path, PATHINFO_EXTENSION));

        $this->previewTitle = $doc->title.' ('.$doc->original_name.')';
        $this->previewDownloadUrl = route('documents.institution.download', $doc);
        $this->previewUrl = route('documents.institution.download', ['document' => $doc, 'inline' => 1]);
        $this->previewIsImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
    }

    public function closePreview(): void
    {
        $this->previewUrl = null;
        $this->previewDownloadUrl = null;
        $this->previewTitle = '';
        $this->previewIsImage = false;
    }

    public function uploadDocument(PrivateStorageService $storage): void
    {
        $inst = auth()->user()->institution()->firstOrFail();

        $this->validate([
            'document_type' => ['required', 'string', 'max:60'],
            'document_title' => ['required', 'string', 'max:255'],
            'document_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:6144'],
        ]);

        $stored = $storage->store($this->document_file, 'private/institution-docs/'.$inst->id);

        InstitutionDocument::create([
            'institution_id' => $inst->id,
            'document_type' => $this->document_type,
            'title' => $this->document_title,
            'original_name' => $stored['original_name'],
            'disk' => $stored['disk'],
            'file_path' => $stored['path'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['size'],
            'verification_status' => VerificationStatus::Pending,
        ]);

        if ($inst->verification_status === VerificationStatus::Rejected) {
            $inst->update(['verification_status' => VerificationStatus::Pending, 'rejection_reason' => null]);
        }

        Cache::forget('admin_nav_badges');
        $this->reset(['document_title', 'document_file']);
        $this->dispatch('notify', message: 'Verification document uploaded securely.');
    }

    public function deleteDocument(int $id, PrivateStorageService $storage): void
    {
        $inst = auth()->user()->institution()->firstOrFail();
        $doc = $inst->documents()->where('id', $id)->firstOrFail();
        $storage->delete($doc->file_path, $doc->disk);
        $doc->delete();
        $this->dispatch('notify', message: 'Document removed.');
    }

    public function render(): View
    {
        $institution = auth()->user()->institution()->with('documents')->firstOrFail();
        $regions = CachedTaxonomy::regions();
        $districts = $this->region_id ? District::select(['id', 'name'])->where('region_id', $this->region_id)->orderBy('name')->get() : collect();

        return view('livewire.employer.institution-profile', compact('institution', 'regions', 'districts'));
    }
}
