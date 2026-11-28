<?php

namespace Tests\Feature;

use App\Models\Finca;
use App\Models\Lote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoteApiTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $user = User::factory()->create();
        $user->rol = $rol;
        $user->save();

        return $user;
    }

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'codigo' => 'LOT-TEST-001',
            'nombre' => 'Lote de prueba',
            'area_total' => '20.0000',
            'estado' => 'activo',
        ], $cambios);
    }

    public function test_administrador_puede_administrar_lotes(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $finca = Finca::factory()->create();

        $id = $this->postJson(
            "/api/fincas/{$finca->id}/lotes",
            $this->datos()
        )
            ->assertCreated()
            ->assertJsonPath('data.codigo', 'LOT-TEST-001')
            ->json('data.id');

        $this->getJson('/api/lotes')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->getJson("/api/fincas/{$finca->id}/lotes")
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->getJson("/api/lotes/{$id}")
            ->assertOk()
            ->assertJsonPath('data.finca_id', $finca->id);

        $this->patchJson("/api/lotes/{$id}", [
            'nombre' => 'Lote actualizado',
            'estado' => 'inactivo',
        ])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Lote actualizado')
            ->assertJsonPath('data.estado', 'inactivo');

        $this->deleteJson("/api/lotes/{$id}")
            ->assertNoContent();

        $this->assertSoftDeleted('lotes', ['id' => $id]);

        $this->getJson("/api/lotes/{$id}")
            ->assertNotFound();
    }

    public function test_validacion_y_codigos_unicos(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $finca = Finca::factory()->create();

        $url = "/api/fincas/{$finca->id}/lotes";

        $this->postJson($url, $this->datos())
            ->assertCreated();

        $this->postJson($url, $this->datos())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('codigo');

        $this->postJson($url, $this->datos([
            'codigo' => 'LOT-TEST-002',
            'nombre' => '',
            'area_total' => '-10',
            'estado' => 'incorrecto',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nombre',
                'area_total',
                'estado',
            ]);

        $this->postJson($url, $this->datos([
            'codigo' => 'LOT-TEST-003',
            'area_total' => '1.12345',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('area_total');

        $otraFinca = Finca::factory()->create();

        $this->postJson(
            "/api/fincas/{$otraFinca->id}/lotes",
            $this->datos()
        )->assertCreated();
    }

    public function test_area_de_lotes_no_supera_area_de_finca(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $finca = Finca::factory()->create([
            'area_total' => '100.0000',
        ]);

        $url = "/api/fincas/{$finca->id}/lotes";

        $id = $this->postJson($url, $this->datos([
            'area_total' => '60.0000',
        ]))
            ->assertCreated()
            ->json('data.id');

        $this->postJson($url, $this->datos([
            'codigo' => 'LOT-TEST-002',
            'area_total' => '50.0000',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('area_total');

        $this->postJson($url, $this->datos([
            'codigo' => 'LOT-TEST-003',
            'area_total' => '40.0000',
        ]))->assertCreated();

        $this->patchJson("/api/lotes/{$id}", [
            'area_total' => '70.0000',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('area_total');
    }

    public function test_no_se_permite_registrar_en_finca_inactiva(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $finca = Finca::factory()->create([
            'estado' => 'inactiva',
        ]);

        $this->postJson(
            "/api/fincas/{$finca->id}/lotes",
            $this->datos()
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('finca_id');
    }

    public function test_roles_y_autenticacion(): void
    {
        $finca = Finca::factory()->create();

        $lote = Lote::factory()->create([
            'finca_id' => $finca->id,
        ]);

        $url = "/api/fincas/{$finca->id}/lotes";

        $this->getJson('/api/lotes')
            ->assertUnauthorized();

        $this->actingAs(
            $this->usuario('consulta'),
            'sanctum'
        );

        $this->getJson('/api/lotes')
            ->assertOk();

        $this->postJson($url, $this->datos())
            ->assertForbidden();

        $this->patchJson("/api/lotes/{$lote->id}", [
            'nombre' => 'Cambio',
        ])->assertForbidden();

        $this->deleteJson("/api/lotes/{$lote->id}")
            ->assertForbidden();

        $this->actingAs(
            $this->usuario('operador'),
            'sanctum'
        );

        $this->postJson($url, $this->datos())
            ->assertCreated();

        $this->patchJson("/api/lotes/{$lote->id}", [
            'nombre' => 'Cambio permitido',
        ])->assertOk();

        $this->deleteJson("/api/lotes/{$lote->id}")
            ->assertForbidden();
    }

    public function test_seeders_son_reproducibles_sin_duplicados(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('lotes', 2);
    }
}
