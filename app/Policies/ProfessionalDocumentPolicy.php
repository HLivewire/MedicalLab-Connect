<?php

namespace App\Policies;

use App\Models\JobApplication;
use App\Models\ProfessionalDocument;
use App\Models\User;

class ProfessionalDocumentPolicy
{
    public function view(User $user, ProfessionalDocument $document): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($document->professionalProfile?->user_id === $user->id) {
            return true;
        }

        if ($user->isEmployer() && $user->institution?->isVerified()) {
            return JobApplication::query()
                ->where('cv_document_id', $document->id)
                ->whereHas('jobVacancy', fn ($q) => $q->where('institution_id', $user->institution->id))
                ->exists();
        }

        return false;
    }

    public function delete(User $user, ProfessionalDocument $document): bool
    {
        return $user->isAdmin() || $document->professionalProfile?->user_id === $user->id;
    }
}
