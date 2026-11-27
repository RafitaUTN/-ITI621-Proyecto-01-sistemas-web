<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_usuario_y_revocacion_del_token(): void
    {
        $user = User::factory()->create(['password' => 'password']);
        $token = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertOk()->json('token');
        $this->withToken($token)->getJson('/api/user')->assertOk()->assertJsonPath('data.id', $user->id);
        $this->withToken($token)->postJson('/api/logout')->assertNoContent();
        app('auth')->forgetGuards();
        $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_credenciales_y_limite_de_login(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => 'nadie@example.test', 'password' => 'incorrecta'])->assertUnprocessable();
        }
        $this->postJson('/api/login', ['email' => 'nadie@example.test', 'password' => 'incorrecta'])->assertTooManyRequests()->assertHeader('Retry-After');
    }

    public function test_limite_por_usuario_autenticado(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('prueba')->plainTextToken;
        for ($i = 0; $i < 60; $i++) {
            $this->withToken($token)->getJson('/api/user')->assertOk();
        }
        $this->withToken($token)->getJson('/api/user')->assertTooManyRequests();
    }
}
