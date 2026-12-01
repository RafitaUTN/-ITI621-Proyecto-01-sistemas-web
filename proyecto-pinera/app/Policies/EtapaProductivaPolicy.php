<?php

namespace App\Policies;

use App\Models\EtapaProductiva;
use App\Models\User;

class EtapaProductivaPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array(
            $user->rol,
            ['administrador', 'operador', 'consulta'],
            true
        );
    }

    public function view(User $user, EtapaProductiva $etapaProductiva): bool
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

    public function update(User $user, EtapaProductiva $etapaProductiva): bool
    {
        return $this->create($user);
    }
}
