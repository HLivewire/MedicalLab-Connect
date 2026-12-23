<?php

namespace App\Policies;

use App\Models\JobVacancy;
use App\Models\User;

class JobVacancyPolicy
{
    public function create(User $user): bool
    {
        return $user->isAdmin() || ($user->isEmployer() && (bool) $user->institution?->isVerified());
    }

    public function update(User $user, JobVacancy $vacancy): bool
    {
        return $user->isAdmin() || ($user->isEmployer() && $vacancy->institution?->user_id === $user->id);
    }

    public function delete(User $user, JobVacancy $vacancy): bool
    {
        return $this->update($user, $vacancy);
    }

    public function moderate(User $user): bool
    {
        return $user->isAdmin();
    }
}
