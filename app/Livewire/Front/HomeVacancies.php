<?php

namespace App\Livewire\Front;

use App\Models\JobVacancy;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class HomeVacancies extends Component
{
    public int $limit = 9;

    public function loadMore(): void
    {
        $this->limit += 9;
    }

    public function render(): View
    {
        $fetched = JobVacancy::query()
            ->select([
                'id',
                'institution_id',
                'region_id',
                'specialization_id',
                'title',
                'slug',
                'employment_type',
                'description',
                'application_deadline',
                'created_at',
            ])
            ->with([
                'institution:id,name,slug',
                'region:id,name',
                'specialization:id,name',
            ])
            ->published()
            ->latest()
            ->take($this->limit + 1)
            ->get();

        $hasMore = $fetched->count() > $this->limit;
        $jobs = $hasMore ? $fetched->take($this->limit) : $fetched;

        return view('livewire.front.home-vacancies', compact('jobs', 'hasMore'));
    }
}
