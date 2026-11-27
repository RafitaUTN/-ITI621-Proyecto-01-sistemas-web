<?php

namespace App\Policies;

use App\Models\Finca;
use App\Models\User;

class FincaPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->rol, ['administrador', 'operador', 'consulta'], true);
    }

    public function view(User $user, Finca $finca): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return in_array($user->rol, ['administrador', 'operador'], true);
    }

    public function update(User $user, Finca $finca): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Finca $finca): bool
    {
        return $user->rol === 'administrador';
    }
}
