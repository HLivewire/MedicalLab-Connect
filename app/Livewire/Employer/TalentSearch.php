<?php

namespace App\Livewire\Employer;

use App\Enums\LabCadre;
use App\Enums\LicenseStatus;
use App\Models\CandidateShortlist;
use App\Models\ProfessionalProfile;
use App\Support\CachedTaxonomy;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.dashboard')]
#[Title('Search Medical Lab Professionals')]
class TalentSearch extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';

    public string $cadre = '';

    public string $regionId = '';

    public string $specializationId = '';

    public string $licenseStatus = '';

    public string $availability = '';

    public int $minExperience = 0;

    public bool $onlyShortlisted = false;

    public function updated(): void
    {
        $this->resetPage();
    }

    public function toggleShortlist(int $profileId): void
    {
        $inst = auth()->user()->institution()->firstOrFail();
        $existing = CandidateShortlist::query()
            ->where('institution_id', $inst->id)
            ->where('professional_profile_id', $profileId)
            ->whereNull('job_vacancy_id')
            ->first();

        if ($existing) {
            $existing->delete();
            $this->dispatch('notify', message: 'Removed candidate from shortlist.');
        } else {
            CandidateShortlist::create([
                'institution_id' => $inst->id,
                'professional_profile_id' => $profileId,
            ]);
            $this->dispatch('notify', message: 'Candidate added to your shortlist.');
        }
    }

    public function render(): View
    {
        $institution = auth()->user()->institution()->firstOrFail();
        $shortlistedIds = $institution->shortlists()->pluck('professional_profile_id')->all();
        $term = trim($this->search);

        $professionals = ProfessionalProfile::query()
            ->with(['user:id,name', 'region:id,name', 'specializations:id,name', 'latestLicense'])
            ->publicVisible()
            ->when($term !== '', function ($q) use ($term): void {
                $q->where(function ($sub) use ($term): void {
                    $sub->where('headline', 'like', '%'.$term.'%')
                        ->orWhere('highest_qualification', 'like', '%'.$term.'%')
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%'.$term.'%'));
                });
            })
            ->when($this->cadre !== '', fn ($q) => $q->where('cadre', $this->cadre))
            ->when($this->regionId !== '', fn ($q) => $q->where('region_id', $this->regionId))
            ->when($this->specializationId !== '', fn ($q) => $q->whereHas('specializations', fn ($s) => $s->where('specializations.id', $this->specializationId)))
            ->when($this->availability !== '', fn ($q) => $q->where('availability_status', $this->availability))
            ->when($this->minExperience > 0, fn ($q) => $q->where('years_of_experience', '>=', $this->minExperience))
            ->when($this->licenseStatus !== '', function ($q): void {
                $q->whereHas('licenses', fn ($l) => $l->where('status', $this->licenseStatus));
            })
            ->when($this->onlyShortlisted, fn ($q) => $q->whereIn('id', $shortlistedIds))
            ->orderByDesc('is_verified')
            ->orderByDesc('years_of_experience')
            ->paginate(10);

        $regions = CachedTaxonomy::regions();
        $specializations = CachedTaxonomy::specializations();
        $licenseStatuses = LicenseStatus::cases();
        $cadres = LabCadre::cases();

        return view('livewire.employer.talent-search', compact('institution', 'professionals', 'shortlistedIds', 'regions', 'specializations', 'licenseStatuses', 'cadres'));
    }
}
