<?php

namespace App\Policies;

use App\Models\Lote;
use App\Models\User;

class LotePolicy
{
    public function viewAny(User $user): bool
    {
        return in_array(
            $user->rol,
            ['administrador', 'operador', 'consulta'],
            true
        );
    }

    public function view(User $user, Lote $lote): bool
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

    public function update(User $user, Lote $lote): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Lote $lote): bool
    {
        return $user->rol === 'administrador';
    }
}
