<?php

namespace App\Policies;

use App\Models\Seccion;
use App\Models\User;

class SeccionPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array(
            $user->rol,
            ['administrador', 'operador', 'consulta'],
            true
        );
    }

    public function view(User $user, Seccion $seccion): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return in_array(
            $user->rol,
            ['administrador', 'operador'],
            true
        );
    }

    public function update(User $user, Seccion $seccion): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Seccion $seccion): bool
    {
        return $user->rol === 'administrador';
    }
}
