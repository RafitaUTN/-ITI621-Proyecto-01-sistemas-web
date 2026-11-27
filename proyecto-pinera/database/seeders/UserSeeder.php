<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }
        foreach (['administrador', 'operador', 'consulta'] as $rol) {
            $user = User::firstOrNew(['email' => $rol.'@example.test']);
            if (! $user->exists) {
                $user->name = ucfirst($rol);
                $user->password = 'password';
                $user->rol = $rol;
                $user->save();
            }
        }
    }
}
