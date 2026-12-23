<?php

namespace App\Policies;

use App\Models\BlogPost;
use App\Models\User;

class BlogPostPolicy
{
    public function create(User $user): bool
    {
        return $user->isProfessional() || $user->isAdmin();
    }

    public function update(User $user, BlogPost $post): bool
    {
        return $user->isAdmin() || $post->author_id === $user->id;
    }

    public function delete(User $user, BlogPost $post): bool
    {
        return $user->isAdmin() || $post->author_id === $user->id;
    }

    public function moderate(User $user): bool
    {
        return $user->isAdmin();
    }
}
