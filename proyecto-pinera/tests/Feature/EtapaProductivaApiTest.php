<?php

namespace Tests\Feature;

use App\Models\EtapaProductiva;
use App\Models\User;
use Database\Seeders\EtapaProductivaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EtapaProductivaApiTest extends TestCase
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
            'codigo' => 'ETP-PRUEBA',
            'nombre' => 'Etapa de prueba',
            'descripcion' => 'Descripción de la etapa de prueba.',
            'orden' => 10,
            'estado' => 'activa',
        ], $cambios);
    }

    public function test_administrador_puede_administrar_catalogo(): void
    {
        $this->actingAs($this->usuario('administrador'), 'sanctum');

        $id = $this->postJson('/api/etapas-productivas', $this->datos())
            ->assertCreated()
            ->assertJsonPath('data.codigo', 'ETP-PRUEBA')
            ->assertJsonPath('data.orden', 10)
            ->json('data.id');

        $this->getJson('/api/etapas-productivas')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $id);

        $this->getJson("/api/etapas-productivas/{$id}")
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Etapa de prueba');

        $this->patchJson("/api/etapas-productivas/{$id}", [
            'nombre' => 'Etapa actualizada',
            'descripcion' => null,
            'estado' => 'inactiva',
        ])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Etapa actualizada')
            ->assertJsonPath('data.descripcion', null)
            ->assertJsonPath('data.estado', 'inactiva');

        $this->assertDatabaseHas('etapas_productivas', [
            'id' => $id,
            'codigo' => 'ETP-PRUEBA',
            'nombre' => 'Etapa actualizada',
            'estado' => 'inactiva',
        ]);
    }

    public function test_valida_datos_obligatorios_y_estado(): void
    {
        $this->actingAs($this->usuario('administrador'), 'sanctum');

        $this->postJson('/api/etapas-productivas', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'codigo',
                'nombre',
                'orden',
                'estado',
            ]);

        $this->postJson('/api/etapas-productivas', $this->datos([
            'orden' => 0,
            'estado' => 'desconocida',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['orden', 'estado']);

        $this->postJson('/api/etapas-productivas', $this->datos([
            'orden' => 65536,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('orden');
    }

    public function test_codigo_y_orden_deben_ser_unicos(): void
    {
        $this->actingAs($this->usuario('administrador'), 'sanctum');

        $etapa = EtapaProductiva::factory()->create([
            'codigo' => 'ETP-EXISTENTE',
            'orden' => 5,
        ]);

        $this->postJson('/api/etapas-productivas', $this->datos([
            'codigo' => $etapa->codigo,
            'orden' => 6,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('codigo');

        $this->postJson('/api/etapas-productivas', $this->datos([
            'codigo' => 'ETP-OTRA',
            'orden' => $etapa->orden,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('orden');

        $this->patchJson("/api/etapas-productivas/{$etapa->id}", [
            'codigo' => $etapa->codigo,
            'orden' => $etapa->orden,
        ])->assertOk();
    }

    public function test_catalogo_requiere_autenticacion(): void
    {
        $etapa = EtapaProductiva::factory()->create();

        $this->getJson('/api/etapas-productivas')->assertUnauthorized();
        $this->getJson("/api/etapas-productivas/{$etapa->id}")
            ->assertUnauthorized();
        $this->postJson('/api/etapas-productivas', $this->datos())
            ->assertUnauthorized();
        $this->patchJson("/api/etapas-productivas/{$etapa->id}", [
            'nombre' => 'Cambio no autorizado',
        ])->assertUnauthorized();
    }

    public function test_consulta_solo_puede_leer_catalogo(): void
    {
        $etapa = EtapaProductiva::factory()->create();

        $this->actingAs($this->usuario('consulta'), 'sanctum');

        $this->getJson('/api/etapas-productivas')->assertOk();
        $this->getJson("/api/etapas-productivas/{$etapa->id}")
            ->assertOk();
        $this->postJson('/api/etapas-productivas', $this->datos())
            ->assertForbidden();
        $this->patchJson("/api/etapas-productivas/{$etapa->id}", [
            'nombre' => 'Cambio prohibido',
        ])->assertForbidden();
    }

    public function test_operador_puede_registrar_y_actualizar(): void
    {
        $this->actingAs($this->usuario('operador'), 'sanctum');

        $id = $this->postJson('/api/etapas-productivas', $this->datos())
            ->assertCreated()
            ->json('data.id');

        $this->patchJson("/api/etapas-productivas/{$id}", [
            'nombre' => 'Cambio del operador',
        ])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Cambio del operador');
    }

    public function test_recurso_inexistente_devuelve_404(): void
    {
        $this->actingAs($this->usuario('administrador'), 'sanctum');

        $this->getJson('/api/etapas-productivas/999999')
            ->assertNotFound();
        $this->patchJson('/api/etapas-productivas/999999', [
            'nombre' => 'No existe',
        ])->assertNotFound();
    }

    public function test_seeder_es_idempotente_y_crea_nueve_etapas(): void
    {
        $this->seed(EtapaProductivaSeeder::class);
        $this->seed(EtapaProductivaSeeder::class);

        $this->assertDatabaseCount('etapas_productivas', 9);
        $this->assertDatabaseHas('etapas_productivas', [
            'codigo' => 'PREPARACION_TERRENO',
            'nombre' => 'Preparación del terreno',
            'orden' => 1,
            'estado' => 'activa',
        ]);
        $this->assertDatabaseHas('etapas_productivas', [
            'codigo' => 'RENOVACION_NUEVO_CICLO',
            'nombre' => 'Renovación o preparación para un nuevo ciclo',
            'orden' => 9,
            'estado' => 'activa',
        ]);
    }

    public function test_catalogo_se_ordena_por_orden_de_presentacion(): void
    {
        $this->seed(EtapaProductivaSeeder::class);
        $this->actingAs($this->usuario('consulta'), 'sanctum');

        $this->getJson('/api/etapas-productivas')
            ->assertOk()
            ->assertJsonPath('meta.total', 9)
            ->assertJsonPath('data.0.codigo', 'PREPARACION_TERRENO')
            ->assertJsonPath('data.0.orden', 1)
            ->assertJsonPath('data.8.codigo', 'RENOVACION_NUEVO_CICLO')
            ->assertJsonPath('data.8.orden', 9);
    }
}
