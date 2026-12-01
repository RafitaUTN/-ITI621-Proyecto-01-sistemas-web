<?php

namespace Tests\Feature;

use App\Models\Finca;
use App\Models\Lote;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnidadProductivaApiTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $user = User::factory()->create();
        $user->rol = $rol;
        $user->save();

        return $user;
    }

    private function seccion(array $cambios = []): Seccion
    {
        $finca = Finca::factory()->create([
            'estado' => 'activa',
            'area_total' => '100.0000',
        ]);
        $lote = Lote::factory()->create([
            'finca_id' => $finca->id,
            'estado' => 'activo',
            'area_total' => '30.0000',
        ]);

        return Seccion::factory()->create(array_merge([
            'lote_id' => $lote->id,
            'estado' => 'activa',
            'area_total' => '20.0000',
            'area_sembrada' => '10.0000',
        ], $cambios));
    }

    private function datos(Seccion $seccion, array $cambios = []): array
    {
        return array_merge([
            'seccion_id' => $seccion->id,
            'codigo' => 'UNI-TEST-001',
            'nombre' => 'Unidad de prueba',
            'superficie_sembrada' => '4.0000',
            'fecha_siembra' => '2026-11-01',
            'estado' => 'activa',
        ], $cambios);
    }

    public function test_registra_dos_unidades_hasta_el_area_exacta(): void
    {
        $this->actingAs($this->usuario('administrador'), 'sanctum');
        $seccion = $this->seccion();

        $primera = $this->postJson(
            '/api/unidades-productivas',
            $this->datos($seccion)
        )
            ->assertCreated()
            ->assertJsonPath('data.superficie_sembrada', '4.0000')
            ->json('data.id');

        $this->postJson('/api/unidades-productivas', $this->datos($seccion, [
            'codigo' => 'UNI-TEST-002',
            'superficie_sembrada' => '6.0000',
        ]))->assertCreated();

        $this->getJson('/api/unidades-productivas')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);
        $this->getJson("/api/unidades-productivas/{$primera}")
            ->assertOk();
        $this->getJson("/api/secciones/{$seccion->id}/unidades-productivas")
            ->assertOk()
            ->assertJsonPath('meta.total', 2);
    }

    public function test_rechaza_exceso_acumulado_sin_modificacion_parcial(): void
    {
        $this->actingAs($this->usuario('administrador'), 'sanctum');
        $seccion = $this->seccion();

        $this->postJson('/api/unidades-productivas', $this->datos($seccion, [
            'superficie_sembrada' => '7.0000',
        ]))->assertCreated();

        $this->postJson('/api/unidades-productivas', $this->datos($seccion, [
            'codigo' => 'UNI-TEST-002',
            'superficie_sembrada' => '3.0001',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('superficie_sembrada');

        $this->assertDatabaseCount('unidades_productivas', 1);
    }

    public function test_valida_superficie_y_precision(): void
    {
        $this->actingAs($this->usuario('administrador'), 'sanctum');
        $seccion = $this->seccion();

        foreach (['0', '-1.0000', '1.12345'] as $indice => $superficie) {
            $this->postJson('/api/unidades-productivas', $this->datos($seccion, [
                'codigo' => "UNI-INVALIDA-{$indice}",
                'superficie_sembrada' => $superficie,
            ]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('superficie_sembrada');
        }
    }

    public function test_rechaza_seccion_inexistente_o_sin_area_sembrada(): void
    {
        $this->actingAs($this->usuario('administrador'), 'sanctum');
        $seccion = $this->seccion(['area_sembrada' => '0.0000']);

        $this->postJson('/api/unidades-productivas', $this->datos($seccion))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('seccion_id');

        $this->postJson('/api/unidades-productivas', $this->datos($seccion, [
            'seccion_id' => 999999,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('seccion_id');
    }

    public function test_rechaza_jerarquia_inactiva(): void
    {
        $this->actingAs($this->usuario('administrador'), 'sanctum');

        $seccionInactiva = $this->seccion(['estado' => 'inactiva']);
        $this->postJson('/api/unidades-productivas', $this->datos($seccionInactiva))
            ->assertUnprocessable();

        $seccionLoteInactivo = $this->seccion();
        $seccionLoteInactivo->lote->update(['estado' => 'inactivo']);
        $this->postJson('/api/unidades-productivas', $this->datos($seccionLoteInactivo))
            ->assertUnprocessable();

        $seccionFincaInactiva = $this->seccion();
        $seccionFincaInactiva->lote->finca->update(['estado' => 'inactiva']);
        $this->postJson('/api/unidades-productivas', $this->datos($seccionFincaInactiva))
            ->assertUnprocessable();
    }

    public function test_codigo_es_unico_dentro_de_la_seccion(): void
    {
        $this->actingAs($this->usuario('administrador'), 'sanctum');
        $seccion = $this->seccion();
        $otraSeccion = $this->seccion();

        $this->postJson('/api/unidades-productivas', $this->datos($seccion))
            ->assertCreated();
        $this->postJson('/api/unidades-productivas', $this->datos($seccion))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('codigo');
        $this->postJson('/api/unidades-productivas', $this->datos($otraSeccion))
            ->assertCreated();
    }

    public function test_unidad_inactiva_conserva_la_reserva_de_superficie(): void
    {
        $this->actingAs($this->usuario('administrador'), 'sanctum');
        $seccion = $this->seccion();

        $this->postJson('/api/unidades-productivas', $this->datos($seccion, [
            'superficie_sembrada' => '8.0000',
            'estado' => 'inactiva',
        ]))->assertCreated();

        $this->postJson('/api/unidades-productivas', $this->datos($seccion, [
            'codigo' => 'UNI-TEST-002',
            'superficie_sembrada' => '2.0001',
        ]))->assertUnprocessable();
    }

    public function test_integracion_impide_reducir_area_o_eliminar_seccion(): void
    {
        $this->actingAs($this->usuario('administrador'), 'sanctum');
        $seccion = $this->seccion();
        UnidadProductiva::factory()->create([
            'seccion_id' => $seccion->id,
            'superficie_sembrada' => '6.0000',
        ]);

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_sin_preparar' => '2.0000',
            'area_preparada' => '3.0000',
            'area_sembrada' => '7.0000',
        ])->assertOk();

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_sin_preparar' => '2.0000',
            'area_preparada' => '3.0000',
            'area_sembrada' => '5.9999',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('area_sembrada');

        $this->assertDatabaseHas('secciones', [
            'id' => $seccion->id,
            'area_sembrada' => '7.0000',
        ]);

        $this->deleteJson("/api/secciones/{$seccion->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('seccion');
        $this->assertDatabaseHas('secciones', [
            'id' => $seccion->id,
            'deleted_at' => null,
        ]);
    }

    public function test_autenticacion_y_roles(): void
    {
        $seccion = $this->seccion();

        $this->postJson('/api/unidades-productivas', $this->datos($seccion))
            ->assertUnauthorized();

        $this->actingAs($this->usuario('consulta'), 'sanctum');
        $this->getJson('/api/unidades-productivas')->assertOk();
        $this->postJson('/api/unidades-productivas', $this->datos($seccion))
            ->assertForbidden();

        $this->actingAs($this->usuario('operador'), 'sanctum');
        $this->postJson('/api/unidades-productivas', $this->datos($seccion))
            ->assertCreated();
    }
}
