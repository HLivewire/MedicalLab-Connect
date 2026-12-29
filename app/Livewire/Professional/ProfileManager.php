<?php

namespace App\Livewire\Professional;

use App\Enums\AvailabilityStatus;
use App\Enums\LabCadre;
use App\Models\District;
use App\Models\Skill;
use App\Support\CachedTaxonomy;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.dashboard')]
#[Title('Professional Profile')]
class ProfileManager extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $phone = '';

    public string $gender = 'male';

    public ?string $cadre = null;

    public ?string $headline = null;

    public ?string $bio = null;

    public int $years_of_experience = 0;

    public ?string $highest_qualification = null;

    public ?int $region_id = null;

    public ?int $district_id = null;

    public string $availability_status = 'available';

    public ?string $linkedin_url = null;

    public bool $is_public = true;

    public mixed $photo = null;

    public ?string $currentPhotoUrl = null;

    public bool $hasCustomPhoto = false;

    /** @var list<int> */
    public array $selectedSpecializations = [];

    /** @var list<int> */
    public array $selectedSkills = [];

    public function mount(): void
    {
        $user = auth()->user();
        $profile = $user->professionalProfile()->with(['specializations', 'skills'])->firstOrFail();

        $this->name = $user->name;
        $this->phone = (string) $user->phone;
        $this->gender = $profile->gender ?: 'male';
        $this->cadre = $profile->cadre?->value;
        $this->headline = $profile->headline;
        $this->bio = $profile->bio;
        $this->years_of_experience = (int) $profile->years_of_experience;
        $this->highest_qualification = $profile->highest_qualification;
        $this->region_id = $profile->region_id;
        $this->district_id = $profile->district_id;
        $this->availability_status = $profile->availability_status?->value ?? AvailabilityStatus::Available->value;
        $this->linkedin_url = $profile->linkedin_url;
        $this->is_public = (bool) $profile->is_public;
        $this->currentPhotoUrl = $profile->avatarUrl();
        $this->hasCustomPhoto = filled($profile->profile_photo_path);
        $this->selectedSpecializations = $profile->specializations->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->selectedSkills = $profile->skills->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function updatedRegionId(): void
    {
        $this->district_id = null;
    }

    public function removePhoto(): void
    {
        $profile = auth()->user()->professionalProfile()->firstOrFail();

        if (filled($profile->profile_photo_path) && str_starts_with($profile->profile_photo_path, 'uploads/avatars/')) {
            File::delete(public_path($profile->profile_photo_path));
        }

        $profile->update(['profile_photo_path' => null]);
        $this->photo = null;
        $this->hasCustomPhoto = false;
        $this->currentPhotoUrl = $profile->fresh()->avatarUrl();
        $this->dispatch('notify', message: 'Profile photo removed; default avatar restored.');
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'cadre' => ['required', Rule::in(array_column(LabCadre::cases(), 'value'))],
            'headline' => ['required', 'string', 'max:180'],
            'bio' => ['nullable', 'string', 'max:3000'],
            'years_of_experience' => ['required', 'integer', 'min:0', 'max:60'],
            'highest_qualification' => ['required', 'string', 'max:100'],
            'region_id' => ['required', 'exists:regions,id'],
            'district_id' => ['nullable', 'exists:districts,id'],
            'availability_status' => ['required', Rule::in(array_column(AvailabilityStatus::cases(), 'value'))],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'is_public' => ['boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'selectedSpecializations' => ['array'],
            'selectedSkills' => ['array'],
        ]);

        $user = auth()->user();
        $profile = $user->professionalProfile()->firstOrFail();
        $photoPath = $profile->profile_photo_path;

        if ($this->photo) {
            File::ensureDirectoryExists(public_path('uploads/avatars'));
            if (filled($photoPath) && str_starts_with($photoPath, 'uploads/avatars/')) {
                File::delete(public_path($photoPath));
            }
            $ext = strtolower($this->photo->getClientOriginalExtension() ?: 'jpg');
            $filename = 'avatar-'.$profile->id.'-'.Str::random(8).'.'.$ext;
            File::copy($this->photo->getRealPath(), public_path('uploads/avatars/'.$filename));
            $photoPath = 'uploads/avatars/'.$filename;
        }

        DB::transaction(function () use ($user, $profile, $photoPath): void {
            $user->update(['name' => $this->name, 'phone' => $this->phone]);

            $profile->update([
                'gender' => $this->gender,
                'cadre' => $this->cadre,
                'headline' => $this->headline,
                'bio' => $this->bio,
                'years_of_experience' => $this->years_of_experience,
                'highest_qualification' => $this->highest_qualification,
                'region_id' => $this->region_id,
                'district_id' => $this->district_id,
                'availability_status' => $this->availability_status,
                'linkedin_url' => $this->linkedin_url,
                'is_public' => $this->is_public,
                'profile_photo_path' => $photoPath,
            ]);

            $profile->specializations()->sync($this->selectedSpecializations);
            $profile->skills()->sync($this->selectedSkills);
        });

        $this->photo = null;
        $this->hasCustomPhoto = filled($photoPath);
        $this->currentPhotoUrl = $profile->fresh()->avatarUrl();

        $this->dispatch('notify', message: 'Professional profile & photo updated successfully.');
    }

    public function render(): View
    {
        $regions = CachedTaxonomy::regions();
        $districts = $this->region_id ? District::select(['id', 'name'])->where('region_id', $this->region_id)->orderBy('name')->get() : collect();
        $specializations = CachedTaxonomy::specializations();
        $skills = Skill::select(['id', 'name'])->orderBy('name')->get();

        return view('livewire.professional.profile-manager', compact('regions', 'districts', 'specializations', 'skills'));
    }
}
