<?php

namespace Tests\Feature;

use App\Models\Finca;
use App\Models\Lote;
use App\Models\Seccion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeccionApiTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $user = User::factory()->create();
        $user->rol = $rol;
        $user->save();

        return $user;
    }

    private function lote(array $cambios = []): Lote
    {
        $finca = Finca::factory()->create([
            'estado' => 'activa',
            'area_total' => '100.0000',
        ]);

        return Lote::factory()->create(array_merge([
            'finca_id' => $finca->id,
            'estado' => 'activo',
            'area_total' => '30.0000',
        ], $cambios));
    }

    private function datos(Lote $lote, array $cambios = []): array
    {
        return array_merge([
            'lote_id' => $lote->id,
            'codigo' => 'SEC-TEST-001',
            'nombre' => 'Seccion de prueba',
            'area_total' => '5.0000',
            'estado' => 'activa',
        ], $cambios);
    }

    public function test_administrador_puede_administrar_secciones(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $lote = $this->lote();

        $id = $this->postJson(
            '/api/secciones',
            $this->datos($lote)
        )
            ->assertCreated()
            ->assertJsonPath('data.codigo', 'SEC-TEST-001')
            ->json('data.id');

        $this->getJson('/api/secciones')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->getJson("/api/lotes/{$lote->id}/secciones")
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->getJson("/api/secciones/{$id}")
            ->assertOk()
            ->assertJsonPath('data.lote_id', $lote->id);

        $this->patchJson("/api/secciones/{$id}", [
            'nombre' => 'Seccion actualizada',
            'estado' => 'inactiva',
        ])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Seccion actualizada')
            ->assertJsonPath('data.estado', 'inactiva');

        $this->deleteJson("/api/secciones/{$id}")
            ->assertNoContent();

        $this->assertSoftDeleted('secciones', ['id' => $id]);

        $this->getJson("/api/secciones/{$id}")
            ->assertNotFound();
    }

    public function test_validacion_y_codigos_unicos(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $lote = $this->lote();

        $this->postJson('/api/secciones', $this->datos($lote))
            ->assertCreated();

        $this->postJson('/api/secciones', $this->datos($lote))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('codigo');

        $this->postJson('/api/secciones', $this->datos($lote, [
            'codigo' => 'SEC-TEST-002',
            'nombre' => '',
            'area_total' => '-5',
            'estado' => 'incorrecto',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nombre',
                'area_total',
                'estado',
            ]);

        $this->postJson('/api/secciones', $this->datos($lote, [
            'codigo' => 'SEC-TEST-003',
            'area_total' => '1.12345',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('area_total');

        $otroLote = $this->lote();

        $this->postJson(
            '/api/secciones',
            $this->datos($otroLote)
        )->assertCreated();
    }

    public function test_area_de_secciones_no_supera_area_del_lote(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $lote = $this->lote();

        $id = $this->postJson('/api/secciones', $this->datos($lote, [
            'area_total' => '20.0000',
        ]))
            ->assertCreated()
            ->json('data.id');

        $this->postJson('/api/secciones', $this->datos($lote, [
            'codigo' => 'SEC-TEST-002',
            'area_total' => '15.0000',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('area_total');

        $this->postJson('/api/secciones', $this->datos($lote, [
            'codigo' => 'SEC-TEST-003',
            'area_total' => '10.0000',
        ]))->assertCreated();

        $this->patchJson("/api/secciones/{$id}", [
            'area_total' => '25.0000',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('area_total');
    }

    public function test_no_se_permite_registrar_en_lote_inactivo(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $lote = $this->lote([
            'estado' => 'inactivo',
        ]);

        $this->postJson('/api/secciones', $this->datos($lote))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lote_id');
    }

    public function test_no_se_permite_registrar_en_lote_inexistente(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $lote = $this->lote();

        $this->postJson('/api/secciones', $this->datos($lote, [
            'lote_id' => 999999,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lote_id');
    }

    public function test_no_se_permite_trasladar_seccion_a_otro_lote(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $lote = $this->lote();
        $otroLote = $this->lote();

        $seccion = Seccion::factory()->create([
            'lote_id' => $lote->id,
        ]);

        $this->patchJson("/api/secciones/{$seccion->id}", [
            'lote_id' => $otroLote->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lote_id');
    }

    public function test_roles_y_autenticacion(): void
    {
        $lote = $this->lote();

        $seccion = Seccion::factory()->create([
            'lote_id' => $lote->id,
        ]);

        $this->getJson('/api/secciones')
            ->assertUnauthorized();

        $this->actingAs(
            $this->usuario('consulta'),
            'sanctum'
        );

        $this->getJson('/api/secciones')
            ->assertOk();

        $this->postJson('/api/secciones', $this->datos($lote))
            ->assertForbidden();

        $this->patchJson("/api/secciones/{$seccion->id}", [
            'nombre' => 'Cambio',
        ])->assertForbidden();

        $this->deleteJson("/api/secciones/{$seccion->id}")
            ->assertForbidden();

        $this->actingAs(
            $this->usuario('operador'),
            'sanctum'
        );

        $this->postJson('/api/secciones', $this->datos($lote))
            ->assertCreated();

        $this->patchJson("/api/secciones/{$seccion->id}", [
            'nombre' => 'Cambio permitido',
        ])->assertOk();

        $this->deleteJson("/api/secciones/{$seccion->id}")
            ->assertForbidden();
    }

    public function test_seeders_son_reproducibles_sin_duplicados(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('secciones', 2);
    }

    public function test_administrador_puede_consultar_y_actualizar_areas(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $lote = $this->lote();

        $seccion = Seccion::factory()->create([
            'lote_id' => $lote->id,
            'area_total' => '20.0000',
        ]);

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_sin_preparar' => '2.0000',
            'area_preparada' => '3.0000',
            'area_sembrada' => '5.0000',
        ])
            ->assertOk()
            ->assertJsonPath('data.area_sin_preparar', '2.0000')
            ->assertJsonPath('data.area_preparada', '3.0000')
            ->assertJsonPath('data.area_sembrada', '5.0000')
            ->assertJsonPath('data.area_disponible', '10.0000');

        $this->getJson("/api/secciones/{$seccion->id}/areas")
            ->assertOk()
            ->assertJsonPath('data.area_disponible', '10.0000');
    }

    public function test_no_permite_superar_area_total_de_seccion(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $lote = $this->lote();

        $seccion = Seccion::factory()->create([
            'lote_id' => $lote->id,
            'area_total' => '20.0000',
        ]);

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_sin_preparar' => '10.0000',
            'area_preparada' => '8.0000',
            'area_sembrada' => '5.0000',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('areas');

        $this->assertDatabaseHas('secciones', [
            'id' => $seccion->id,
            'area_sin_preparar' => '0.0000',
            'area_preparada' => '0.0000',
            'area_sembrada' => '0.0000',
        ]);
    }

    public function test_usuario_consulta_no_puede_actualizar_areas(): void
    {
        $lote = $this->lote();

        $seccion = Seccion::factory()->create([
            'lote_id' => $lote->id,
            'area_total' => '20.0000',
        ]);

        $this->actingAs(
            $this->usuario('consulta'),
            'sanctum'
        );

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_sin_preparar' => '2.0000',
            'area_preparada' => '3.0000',
            'area_sembrada' => '5.0000',
        ])->assertForbidden();
    }

    public function test_resumen_de_areas_por_lote(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $lote = $this->lote();

        Seccion::factory()->create([
            'lote_id' => $lote->id,
            'area_total' => '20.0000',
            'area_sin_preparar' => '2.0000',
            'area_preparada' => '3.0000',
            'area_sembrada' => '5.0000',
        ]);

        $this->getJson("/api/lotes/{$lote->id}/areas")
            ->assertOk()
            ->assertJsonPath('data.area_total', '30.0000')
            ->assertJsonPath('data.area_total_secciones', '20.0000')
            ->assertJsonPath('data.area_sin_preparar', '2.0000')
            ->assertJsonPath('data.area_preparada', '3.0000')
            ->assertJsonPath('data.area_sembrada', '5.0000')
            ->assertJsonPath('data.area_disponible', '10.0000')
            ->assertJsonPath('data.area_sin_asignar_a_secciones', '10.0000')
            ->assertJsonPath('data.cantidad_secciones', 1);
    }

    public function test_resumen_de_areas_por_finca(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $lote = $this->lote();

        Seccion::factory()->create([
            'lote_id' => $lote->id,
            'area_total' => '20.0000',
            'area_sin_preparar' => '2.0000',
            'area_preparada' => '3.0000',
            'area_sembrada' => '5.0000',
        ]);

        Seccion::factory()->create([
            'lote_id' => $lote->id,
            'area_total' => '10.0000',
            'area_sin_preparar' => '1.0000',
            'area_preparada' => '2.0000',
            'area_sembrada' => '3.0000',
        ]);

        $this->getJson("/api/fincas/{$lote->finca_id}/areas")
            ->assertOk()
            ->assertJsonPath('data.area_total', '100.0000')
            ->assertJsonPath('data.area_total_secciones', '30.0000')
            ->assertJsonPath('data.area_sin_preparar', '3.0000')
            ->assertJsonPath('data.area_preparada', '5.0000')
            ->assertJsonPath('data.area_sembrada', '8.0000')
            ->assertJsonPath('data.area_disponible', '14.0000')
            ->assertJsonPath('data.area_sin_asignar_a_secciones', '70.0000')
            ->assertJsonPath('data.cantidad_secciones', 2);
    }

    public function test_filtrar_secciones_por_condicion_productiva(): void
    {
        $this->actingAs(
            $this->usuario('consulta'),
            'sanctum'
        );

        $lote = $this->lote();

        $sembrada = Seccion::factory()->create([
            'lote_id' => $lote->id,
            'area_total' => '10.0000',
            'area_sembrada' => '10.0000',
        ]);

        $preparada = Seccion::factory()->create([
            'lote_id' => $lote->id,
            'area_total' => '10.0000',
            'area_preparada' => '10.0000',
        ]);

        $disponible = Seccion::factory()->create([
            'lote_id' => $lote->id,
            'area_total' => '5.0000',
        ]);

        $sinPreparar = Seccion::factory()->create([
            'lote_id' => $lote->id,
            'area_total' => '5.0000',
            'area_sin_preparar' => '5.0000',
        ]);

        $casos = [
            'sembrada' => $sembrada->id,
            'preparada' => $preparada->id,
            'disponible' => $disponible->id,
            'sin_preparar' => $sinPreparar->id,
        ];

        foreach ($casos as $condicion => $id) {
            $respuesta = $this->getJson(
                "/api/secciones?condicion={$condicion}"
            )
                ->assertOk()
                ->assertJsonPath('meta.total', 1)
                ->assertJsonPath('data.0.id', $id);

            $this->assertStringContainsString(
                "condicion={$condicion}",
                $respuesta->json('links.first')
            );

            $this->assertStringContainsString(
                "condicion={$condicion}",
                $respuesta->json('links.last')
            );
        }
    }

    public function test_no_permite_condicion_productiva_invalida(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $this->getJson('/api/secciones?condicion=incorrecta')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('condicion');
    }

    public function test_no_reducir_seccion_por_debajo_de_areas_clasificadas(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $lote = $this->lote();

        $seccion = Seccion::factory()->create([
            'lote_id' => $lote->id,
            'area_total' => '20.0000',
            'area_sin_preparar' => '3.0000',
            'area_preparada' => '5.0000',
            'area_sembrada' => '7.0000',
        ]);

        $this->patchJson("/api/secciones/{$seccion->id}", [
            'area_total' => '10.0000',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('area_total');

        $this->patchJson("/api/secciones/{$seccion->id}", [
            'area_total' => '15.0000',
        ])
            ->assertOk()
            ->assertJsonPath('data.area_disponible', '0.0000');
    }

    public function test_no_permite_areas_negativas(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $lote = $this->lote();

        $seccion = Seccion::factory()->create([
            'lote_id' => $lote->id,
            'area_total' => '20.0000',
        ]);

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_sin_preparar' => '-1.0000',
            'area_preparada' => '-2.0000',
            'area_sembrada' => '-3.0000',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'area_sin_preparar',
                'area_preparada',
                'area_sembrada',
            ]);
    }

    public function test_no_actualizar_areas_de_seccion_inactiva(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $lote = $this->lote();

        $seccion = Seccion::factory()->create([
            'lote_id' => $lote->id,
            'area_total' => '20.0000',
            'estado' => 'inactiva',
        ]);

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_sin_preparar' => '2.0000',
            'area_preparada' => '3.0000',
            'area_sembrada' => '5.0000',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('seccion');
    }

    public function test_no_actualizar_areas_de_lote_inactivo(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $lote = $this->lote([
            'estado' => 'inactivo',
        ]);

        $seccion = Seccion::factory()->create([
            'lote_id' => $lote->id,
            'area_total' => '20.0000',
            'estado' => 'activa',
        ]);

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_sin_preparar' => '2.0000',
            'area_preparada' => '3.0000',
            'area_sembrada' => '5.0000',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lote_id');
    }

    public function test_areas_requieren_autenticacion(): void
    {
        $lote = $this->lote();

        $seccion = Seccion::factory()->create([
            'lote_id' => $lote->id,
        ]);

        $this->getJson("/api/secciones/{$seccion->id}/areas")
            ->assertUnauthorized();

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_sin_preparar' => 1,
            'area_preparada' => 1,
            'area_sembrada' => 1,
        ])->assertUnauthorized();

        $this->getJson("/api/lotes/{$lote->id}/areas")
            ->assertUnauthorized();

        $this->getJson("/api/fincas/{$lote->finca_id}/areas")
            ->assertUnauthorized();
    }

    public function test_operador_puede_actualizar_areas(): void
    {
        $this->actingAs(
            $this->usuario('operador'),
            'sanctum'
        );

        $lote = $this->lote();

        $seccion = Seccion::factory()->create([
            'lote_id' => $lote->id,
            'area_total' => '20.0000',
            'estado' => 'activa',
        ]);

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_sin_preparar' => '2.0000',
            'area_preparada' => '3.0000',
            'area_sembrada' => '5.0000',
        ])
            ->assertOk()
            ->assertJsonPath('data.area_disponible', '10.0000');
    }

    public function test_areas_no_permiten_mas_de_cuatro_decimales(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $lote = $this->lote();

        $seccion = Seccion::factory()->create([
            'lote_id' => $lote->id,
            'area_total' => '20.0000',
        ]);

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_sin_preparar' => '1.12345',
            'area_preparada' => '2.12345',
            'area_sembrada' => '3.12345',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'area_sin_preparar',
                'area_preparada',
                'area_sembrada',
            ]);
    }

    public function test_consultar_areas_de_seccion_eliminada(): void
    {
        $this->actingAs(
            $this->usuario('administrador'),
            'sanctum'
        );

        $lote = $this->lote();

        $seccion = Seccion::factory()->create([
            'lote_id' => $lote->id,
        ]);

        $seccion->delete();

        $this->getJson("/api/secciones/{$seccion->id}/areas")
            ->assertNotFound();
    }

    public function test_resumen_de_lote_sin_secciones(): void
    {
        $this->actingAs(
            $this->usuario('consulta'),
            'sanctum'
        );

        $lote = $this->lote();

        $this->getJson("/api/lotes/{$lote->id}/areas")
            ->assertOk()
            ->assertJsonPath('data.cantidad_secciones', 0)
            ->assertJsonPath('data.area_total_secciones', '0.0000')
            ->assertJsonPath('data.area_sin_preparar', '0.0000')
            ->assertJsonPath('data.area_preparada', '0.0000')
            ->assertJsonPath('data.area_sembrada', '0.0000')
            ->assertJsonPath('data.area_disponible', '0.0000')
            ->assertJsonPath('data.area_sin_asignar_a_secciones', '30.0000');
    }
}
