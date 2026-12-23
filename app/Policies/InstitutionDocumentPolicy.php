<?php

namespace App\Policies;

use App\Models\InstitutionDocument;
use App\Models\User;

class InstitutionDocumentPolicy
{
    public function view(User $user, InstitutionDocument $document): bool
    {
        return $user->isAdmin() || $document->institution?->user_id === $user->id;
    }

    public function delete(User $user, InstitutionDocument $document): bool
    {
        return $user->isAdmin() || $document->institution?->user_id === $user->id;
    }
}
