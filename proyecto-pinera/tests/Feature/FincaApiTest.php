<?php

namespace Tests\Feature;

use App\Models\Finca;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FincaApiTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $user = User::factory()->create();
        $user->rol = $rol;
        $user->save();

        return $user;
    }

    private function datos(): array
    {
        return ['nombre' => 'Finca Norte', 'codigo' => 'FIN-42', 'ubicacion' => 'Alajuela', 'area_total' => '20.1234', 'estado' => 'activa'];
    }

    public function test_administrador_puede_administrar_y_eliminar_logicamente(): void
    {
        $this->actingAs($this->usuario('administrador'), 'sanctum');
        $id = $this->postJson('/api/fincas', $this->datos())->assertCreated()->assertJsonPath('data.area_total', '20.1234')->json('data.id');
        $this->getJson('/api/fincas')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/fincas/'.$id)->assertOk()->assertJsonPath('data.codigo', 'FIN-42');
        $this->patchJson('/api/fincas/'.$id, ['estado' => 'inactiva'])->assertOk()->assertJsonPath('data.estado', 'inactiva');
        $this->deleteJson('/api/fincas/'.$id)->assertNoContent();
        $this->assertSoftDeleted('fincas', ['id' => $id]);
        $this->getJson('/api/fincas/'.$id)->assertNotFound();
        $this->postJson('/api/fincas', $this->datos())->assertUnprocessable()->assertJsonValidationErrors('codigo');
    }

    public function test_validacion_y_codigos_unicos(): void
    {
        $this->actingAs($this->usuario('operador'), 'sanctum');
        Finca::factory()->create(['codigo' => 'FIN-42']);
        $this->postJson('/api/fincas', $this->datos())->assertUnprocessable()->assertJsonValidationErrors('codigo');
        $this->postJson('/api/fincas', ['nombre' => '', 'codigo' => 'X', 'ubicacion' => 'X', 'area_total' => '-1', 'estado' => 'otro'])->assertUnprocessable()->assertJsonValidationErrors(['nombre', 'area_total', 'estado']);
        $this->postJson('/api/fincas', array_merge($this->datos(), ['codigo' => 'Y', 'area_total' => '1.23456']))->assertUnprocessable()->assertJsonValidationErrors('area_total');
        $this->getJson('/api/fincas/999')->assertNotFound();
    }

    public function test_roles_y_autenticacion(): void
    {
        $finca = Finca::factory()->create();
        $this->getJson('/api/fincas')->assertUnauthorized();
        $this->withToken('token-invalido')->getJson('/api/fincas')->assertUnauthorized();
        $this->actingAs($this->usuario('consulta'), 'sanctum');
        $this->getJson('/api/fincas')->assertOk();
        $this->postJson('/api/fincas', [])->assertForbidden();
        $this->patchJson('/api/fincas/'.$finca->id, ['nombre' => 'Cambio'])->assertForbidden();
        $this->deleteJson('/api/fincas/'.$finca->id)->assertForbidden();
        $this->actingAs($this->usuario('operador'), 'sanctum');
        $this->postJson('/api/fincas', $this->datos())->assertCreated();
        $this->patchJson('/api/fincas/'.$finca->id, ['nombre' => 'Cambio'])->assertOk();
        $this->deleteJson('/api/fincas/'.$finca->id)->assertForbidden();
    }

    public function test_seeders_son_reproducibles_sin_duplicados(): void
    {
        $this->seed();
        $this->seed();
        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('fincas', 1);
        $this->assertDatabaseHas('users', ['email' => 'operador@example.test', 'rol' => 'operador']);
    }
}
