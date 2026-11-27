<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Chapter;
use App\Models\User;
use App\Models\Work;

/**
 * Todo capítulo novo passa pela curadoria, mesmo em obra já aprovada.
 */
class ChapterPolicy
{
    public function view(?User $user, Chapter $chapter): bool
    {
        if ($chapter->isPublished() && $chapter->work->isPublished()) {
            return true;
        }

        return $user !== null && ($user->isStaff() || $chapter->work->isOwnedBy($user));
    }

    public function create(User $user, Work $work): bool
    {
        return $user->hasRole(Role::Editor, Role::Admin)
            || ($user->hasRole(Role::Author) && $work->isOwnedBy($user));
    }

    public function update(User $user, Chapter $chapter): bool
    {
        return $this->create($user, $chapter->work);
    }

    public function review(User $user, Chapter $chapter): bool
    {
        return $user->isReviewer();
    }

    public function delete(User $user, Chapter $chapter): bool
    {
        return $user->hasRole(Role::Admin);
    }
}
