<?php

namespace App\Livewire\Front;

use App\Models\ProfessionalProfile;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.front')]
class ProfessionalShow extends Component
{
    public ProfessionalProfile $profile;

    public function mount(string $slug): void
    {
        $this->profile = ProfessionalProfile::query()
            ->with(['user', 'region', 'district', 'specializations', 'skills', 'educations', 'workExperiences', 'latestLicense'])
            ->where('slug', $slug)
            ->firstOrFail();

        if (! $this->profile->is_public && auth()->id() !== $this->profile->user_id && ! auth()->user()?->isAdmin()) {
            abort(404);
        }
    }

    public function render(): View
    {
        return view('livewire.front.professional-show')
            ->title($this->profile->user->name.' — Lab Professional');
    }
}
