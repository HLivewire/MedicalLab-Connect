<?php

namespace App\Livewire\Employer;

use App\Enums\InstitutionType;
use App\Enums\VerificationStatus;
use App\Models\District;
use App\Models\InstitutionDocument;
use App\Models\Region;
use App\Services\PrivateStorageService;
use Illuminate\Contracts\View\View;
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

    public ?int $region_id = null;

    public ?int $district_id = null;

    public string $address = '';

    public string $website = '';

    public string $contact_email = '';

    public string $contact_phone = '';

    public string $description = '';

    // Supporting document upload
    public string $document_type = 'MoH Facility Registration';

    public string $document_title = '';

    public mixed $document_file = null;

    public function mount(): void
    {
        $inst = auth()->user()->institution()->firstOrFail();
        $this->name = $inst->name;
        $this->institution_type = $inst->institution_type->value;
        $this->registration_number = (string) $inst->registration_number;
        $this->region_id = $inst->region_id;
        $this->district_id = $inst->district_id;
        $this->address = (string) $inst->address;
        $this->website = (string) $inst->website;
        $this->contact_email = (string) $inst->contact_email;
        $this->contact_phone = (string) $inst->contact_phone;
        $this->description = (string) $inst->description;
    }

    public function updatedRegionId(): void
    {
        $this->district_id = null;
    }

    public function saveProfile(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'institution_type' => ['required', Rule::in(array_column(InstitutionType::cases(), 'value'))],
            'registration_number' => ['required', 'string', 'max:100'],
            'region_id' => ['required', 'exists:regions,id'],
            'district_id' => ['nullable', 'exists:districts,id'],
            'address' => ['required', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'description' => ['required', 'string', 'max:3000'],
        ]);

        auth()->user()->institution()->firstOrFail()->update([
            'name' => $this->name,
            'institution_type' => $this->institution_type,
            'registration_number' => $this->registration_number,
            'region_id' => $this->region_id,
            'district_id' => $this->district_id,
            'address' => $this->address,
            'website' => $this->website ?: null,
            'contact_email' => $this->contact_email,
            'contact_phone' => $this->contact_phone,
            'description' => $this->description,
        ]);

        $this->dispatch('notify', message: 'Institution profile saved.');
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

        $this->reset(['document_title', 'document_file']);
        $this->dispatch('notify', message: 'Verification document uploaded for administrator review.');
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
        $regions = Region::orderBy('name')->get();
        $districts = $this->region_id ? District::where('region_id', $this->region_id)->orderBy('name')->get() : collect();

        return view('livewire.employer.institution-profile', compact('institution', 'regions', 'districts'));
    }
}
