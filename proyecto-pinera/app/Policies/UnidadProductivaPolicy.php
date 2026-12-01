<?php

namespace App\Policies;

use App\Models\UnidadProductiva;
use App\Models\User;

class UnidadProductivaPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->rol, ['administrador', 'operador', 'consulta'], true);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, UnidadProductiva $unidadProductiva): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return in_array($user->rol, ['administrador', 'operador'], true);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, UnidadProductiva $unidadProductiva): bool
    {
        return $this->create($user);
    }
}
