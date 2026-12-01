<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use App\Models\Work;

/**
 * Regras de curadoria das obras:
 * - público vê só obra aprovada e publicada;
 * - autor vê e edita as próprias (edição de obra aprovada vira revisão pendente);
 * - editor edita o catálogo, mas não aprova;
 * - curador e admin aprovam ou recusam.
 */
class WorkPolicy
{
    public function view(?User $user, Work $work): bool
    {
        if ($work->isPublished()) {
            return true;
        }

        return $user !== null && ($user->isStaff() || $work->isOwnedBy($user));
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Author, Role::Editor, Role::Admin);
    }

    /** Equipe (inclusive curador) edita qualquer obra; autor, só as próprias. */
    public function update(User $user, Work $work): bool
    {
        return $user->isStaff()
            || ($user->hasRole(Role::Author) && $work->isOwnedBy($user));
    }

    /** Aprovar/recusar a obra e as revisões propostas. */
    public function review(User $user, Work $work): bool
    {
        return $user->isReviewer();
    }

    public function delete(User $user, Work $work): bool
    {
        return $user->hasRole(Role::Admin);
    }

    /** Restaurar obra removida (lixeira). */
    public function restore(User $user, Work $work): bool
    {
        return $user->hasRole(Role::Admin);
    }
}
