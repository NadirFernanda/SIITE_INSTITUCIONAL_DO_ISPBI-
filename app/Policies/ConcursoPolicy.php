<?php

namespace App\Policies;

use App\Models\Concurso;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ConcursoPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['investigacao_cientifica', 'admin'], true);
    }

    public function view(User $user, Concurso $concurso): bool
    {
        return $concurso->status === 'published' || in_array($user->role, ['investigacao_cientifica', 'admin'], true);
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['investigacao_cientifica', 'admin'], true);
    }

    public function update(User $user, Concurso $concurso): bool
    {
        return in_array($user->role, ['investigacao_cientifica', 'admin'], true);
    }

    public function delete(User $user, Concurso $concurso): bool
    {
        return in_array($user->role, ['investigacao_cientifica', 'admin'], true);
    }

    public function restore(User $user, Concurso $concurso): bool
    {
        return in_array($user->role, ['investigacao_cientifica', 'admin'], true);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Concurso $concurso): bool
    {
        return in_array($user->role, ['investigacao_cientifica', 'admin'], true);
    }
}
