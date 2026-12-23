<?php

namespace App\Livewire\Front;

use App\Enums\AvailabilityStatus;
use App\Models\ProfessionalProfile;
use App\Support\CachedTaxonomy;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.front')]
#[Title('Medical Laboratory Professionals Directory')]
class ProfessionalDirectory extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    #[Url]
    public string $search = '';

    #[Url]
    public string $region = '';

    #[Url]
    public string $specialization = '';

    #[Url]
    public string $availability = '';

    #[Url]
    public bool $verifiedOnly = false;

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $professionals = ProfessionalProfile::query()
            ->select([
                'id',
                'user_id',
                'slug',
                'cadre',
                'headline',
                'gender',
                'years_of_experience',
                'highest_qualification',
                'region_id',
                'availability_status',
                'profile_photo_path',
                'is_verified',
            ])
            ->with([
                'user:id,name',
                'region:id,name',
                'specializations:id,name',
            ])
            ->publicVisible()
            ->when($this->search !== '', function ($q): void {
                $q->where(function ($sub): void {
                    $sub->where('headline', 'like', '%'.$this->search.'%')
                        ->orWhere('highest_qualification', 'like', '%'.$this->search.'%')
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%'.$this->search.'%'));
                });
            })
            ->when($this->region !== '', fn ($q) => $q->where('region_id', $this->region))
            ->when($this->specialization !== '', fn ($q) => $q->whereHas('specializations', fn ($s) => $s->where('specializations.id', $this->specialization)))
            ->when($this->availability !== '', fn ($q) => $q->where('availability_status', $this->availability))
            ->when($this->verifiedOnly, fn ($q) => $q->where('is_verified', true))
            ->orderByDesc('is_verified')
            ->orderByDesc('years_of_experience')
            ->paginate(12);

        $regions = CachedTaxonomy::regions();
        $specializations = CachedTaxonomy::specializations();
        $availabilities = AvailabilityStatus::cases();

        return view('livewire.front.professional-directory', compact('professionals', 'regions', 'specializations', 'availabilities'));
    }
}
