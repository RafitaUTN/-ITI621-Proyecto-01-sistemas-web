<?php

namespace Tests\Feature;

use App\Models\EtapaProductiva;
use App\Models\Finca;
use App\Models\HistorialEtapa;
use App\Models\Lote;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class HistorialEtapaApiTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $user = User::factory()->create();
        $user->rol = $rol;
        $user->save();

        return $user;
    }

    private function unidad(array $cambios = []): UnidadProductiva
    {
        $finca = Finca::factory()->create(['estado' => 'activa']);
        $lote = Lote::factory()->create(['finca_id' => $finca->id, 'estado' => 'activo']);
        $seccion = Seccion::factory()->create([
            'lote_id' => $lote->id,
            'estado' => 'activa',
            'area_total' => '10.0000',
            'area_sembrada' => '10.0000',
        ]);

        return UnidadProductiva::factory()->create(array_merge([
            'seccion_id' => $seccion->id,
            'superficie_sembrada' => '4.0000',
            'fecha_siembra' => '2026-11-01',
            'estado' => 'activa',
        ], $cambios));
    }

    private function etapa(array $cambios = []): EtapaProductiva
    {
        return EtapaProductiva::factory()->create(array_merge(['estado' => 'activa'], $cambios));
    }

    private function cambiar(UnidadProductiva $unidad, EtapaProductiva $etapa, string $fecha): TestResponse
    {
        return $this->patchJson("/api/unidades-productivas/{$unidad->id}/etapa", [
            'etapa_productiva_id' => $etapa->id,
            'fecha_inicio' => $fecha,
            'observaciones' => 'Cambio probado.',
        ]);
    }

    public function test_primera_asociacion_crea_etapa_vigente(): void
    {
        $this->actingAs($this->usuario('administrador'), 'sanctum');
        $unidad = $this->unidad();
        $etapa = $this->etapa();

        $this->cambiar($unidad, $etapa, '2026-11-02')
            ->assertOk()
            ->assertJsonPath('data.etapa_productiva_id', $etapa->id)
            ->assertJsonPath('data.fecha_fin', null)
            ->assertJsonPath('data.estado', 'vigente');

        $this->assertDatabaseCount('historial_etapas', 1);
    }

    public function test_cambio_cierra_anterior_y_conserva_historial(): void
    {
        $this->actingAs($this->usuario('administrador'), 'sanctum');
        $unidad = $this->unidad();
        $primera = $this->etapa(['orden' => 20]);
        $segunda = $this->etapa(['orden' => 1]);

        $this->cambiar($unidad, $primera, '2026-11-02')->assertOk();
        $this->cambiar($unidad, $segunda, '2026-11-10')->assertOk();

        $this->assertDatabaseHas('historial_etapas', [
            'unidad_productiva_id' => $unidad->id,
            'etapa_productiva_id' => $primera->id,
            'estado' => 'finalizada',
        ]);
        $this->assertSame(
            '2026-11-10',
            HistorialEtapa::query()
                ->where('etapa_productiva_id', $primera->id)
                ->firstOrFail()
                ->fecha_fin
                ->format('Y-m-d')
        );
        $this->assertDatabaseHas('historial_etapas', [
            'unidad_productiva_id' => $unidad->id,
            'etapa_productiva_id' => $segunda->id,
            'fecha_fin' => null,
            'estado' => 'vigente',
        ]);
        $this->getJson("/api/unidades-productivas/{$unidad->id}/historial")
            ->assertOk()
            ->assertJsonPath('meta.total', 2);
    }

    public function test_varias_transiciones_y_mismo_dia_mantienen_un_solo_vigente(): void
    {
        $this->actingAs($this->usuario('operador'), 'sanctum');
        $unidad = $this->unidad();
        $etapas = [
            $this->etapa(['orden' => 1]),
            $this->etapa(['orden' => 3]),
            $this->etapa(['orden' => 2]),
        ];

        $this->cambiar($unidad, $etapas[0], '2026-11-05')->assertOk();
        $this->cambiar($unidad, $etapas[1], '2026-11-05')->assertOk();
        $this->cambiar($unidad, $etapas[2], '2026-11-06')->assertOk();

        $this->assertDatabaseCount('historial_etapas', 3);
        $this->assertSame(1, HistorialEtapa::query()
            ->where('unidad_productiva_id', $unidad->id)
            ->where('estado', 'vigente')
            ->whereNull('fecha_fin')->count());
    }

    public function test_dos_unidades_evolucionan_independientemente(): void
    {
        $this->actingAs($this->usuario('administrador'), 'sanctum');
        $primera = $this->unidad();
        $segunda = UnidadProductiva::factory()->create([
            'seccion_id' => $primera->seccion_id,
            'fecha_siembra' => '2026-11-01',
        ]);
        $etapaA = $this->etapa(['orden' => 1]);
        $etapaB = $this->etapa(['orden' => 2]);

        $this->cambiar($primera, $etapaA, '2026-11-02')->assertOk();
        $this->cambiar($segunda, $etapaB, '2026-11-03')->assertOk();

        $this->assertDatabaseHas('historial_etapas', [
            'unidad_productiva_id' => $primera->id,
            'etapa_productiva_id' => $etapaA->id,
        ]);
        $this->assertDatabaseHas('historial_etapas', [
            'unidad_productiva_id' => $segunda->id,
            'etapa_productiva_id' => $etapaB->id,
        ]);
    }

    public function test_rechaza_etapa_inexistente_inactiva_o_redundante(): void
    {
        $this->actingAs($this->usuario('administrador'), 'sanctum');
        $unidad = $this->unidad();
        $activa = $this->etapa();
        $inactiva = $this->etapa(['estado' => 'inactiva']);

        $this->patchJson("/api/unidades-productivas/{$unidad->id}/etapa", [
            'etapa_productiva_id' => 999999,
            'fecha_inicio' => '2026-11-02',
        ])->assertUnprocessable();
        $this->cambiar($unidad, $inactiva, '2026-11-02')->assertUnprocessable();
        $this->cambiar($unidad, $activa, '2026-11-02')->assertOk();
        $this->cambiar($unidad, $activa, '2026-11-03')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('etapa_productiva_id');

        $this->assertDatabaseCount('historial_etapas', 1);
    }

    public function test_valida_fechas_sin_prohibir_futuras(): void
    {
        $this->actingAs($this->usuario('administrador'), 'sanctum');
        $unidad = $this->unidad();
        $primera = $this->etapa(['orden' => 1]);
        $segunda = $this->etapa(['orden' => 2]);

        $this->cambiar($unidad, $primera, '2026-10-31')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('fecha_inicio');
        $this->cambiar($unidad, $primera, '2030-01-01')->assertOk();
        $this->cambiar($unidad, $segunda, '2029-12-31')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('fecha_inicio');

        $this->assertDatabaseCount('historial_etapas', 1);
        $this->assertDatabaseHas('historial_etapas', [
            'etapa_productiva_id' => $primera->id,
            'fecha_fin' => null,
            'estado' => 'vigente',
        ]);
    }

    public function test_rechaza_unidad_inactiva_sin_historial_parcial(): void
    {
        $this->actingAs($this->usuario('administrador'), 'sanctum');
        $unidad = $this->unidad(['estado' => 'inactiva']);

        $this->cambiar($unidad, $this->etapa(), '2026-11-02')
            ->assertUnprocessable();
        $this->assertDatabaseCount('historial_etapas', 0);
    }

    public function test_autenticacion_y_autorizacion_de_transiciones(): void
    {
        $unidad = $this->unidad();
        $etapa = $this->etapa();

        $this->cambiar($unidad, $etapa, '2026-11-02')->assertUnauthorized();

        $this->actingAs($this->usuario('consulta'), 'sanctum');
        $this->getJson("/api/unidades-productivas/{$unidad->id}/historial")
            ->assertOk();
        $this->cambiar($unidad, $etapa, '2026-11-02')->assertForbidden();
    }
}
