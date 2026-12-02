<?php

namespace Tests\Feature;

use App\Models\EtapaProductiva;
use App\Models\Finca;
use App\Models\HistorialEtapa;
use App\Models\Lote;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use App\Models\User;
use App\Services\ConsultaProduccionPorEtapa;
use Database\Seeders\F4DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsultaProductivaApiTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $user = User::factory()->create();
        $user->rol = $rol;
        $user->save();

        return $user;
    }

    private function seccion(string $areaSembrada = '10.0000'): Seccion
    {
        $finca = Finca::factory()->create(['estado' => 'activa']);
        $lote = Lote::factory()->create([
            'finca_id' => $finca->id,
            'estado' => 'activo',
            'area_total' => '30.0000',
        ]);

        return Seccion::factory()->create([
            'lote_id' => $lote->id,
            'estado' => 'activa',
            'area_total' => '20.0000',
            'area_sembrada' => $areaSembrada,
        ]);
    }

    private function unidad(Seccion $seccion, string $area): UnidadProductiva
    {
        return UnidadProductiva::factory()->create([
            'seccion_id' => $seccion->id,
            'superficie_sembrada' => $area,
            'fecha_siembra' => '2026-11-01',
        ]);
    }

    private function vigente(
        UnidadProductiva $unidad,
        EtapaProductiva $etapa
    ): HistorialEtapa {
        return HistorialEtapa::factory()->create([
            'unidad_productiva_id' => $unidad->id,
            'etapa_productiva_id' => $etapa->id,
            'fecha_inicio' => '2026-11-02',
            'fecha_fin' => null,
            'estado' => 'vigente',
        ]);
    }

    public function test_unidad_sin_etapa_devuelve_null_e_historial_vacio(): void
    {
        $this->actingAs($this->usuario('consulta'), 'sanctum');
        $unidad = $this->unidad($this->seccion(), '2.0000');

        $this->getJson("/api/unidades-productivas/{$unidad->id}/etapa")
            ->assertOk()
            ->assertJsonPath('data.unidad_productiva_id', $unidad->id)
            ->assertJsonPath('data.etapa_vigente', null);

        $this->getJson("/api/unidades-productivas/{$unidad->id}/historial")
            ->assertOk()
            ->assertJsonPath('meta.total', 0)
            ->assertJsonCount(0, 'data');
    }

    public function test_seccion_sin_area_o_unidades_devuelve_coleccion_vacia_clara(): void
    {
        $this->actingAs($this->usuario('consulta'), 'sanctum');
        $seccion = $this->seccion('0.0000');

        $this->getJson("/api/secciones/{$seccion->id}/etapas")
            ->assertOk()
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('seccion.area_sembrada', '0.0000')
            ->assertJsonPath('seccion.area_asignada_unidades', '0.0000')
            ->assertJsonPath('seccion.area_sin_asignar_unidades', '0.0000');
    }

    public function test_seccion_representa_unidades_en_etapas_distintas_y_sin_etapa(): void
    {
        $this->actingAs($this->usuario('consulta'), 'sanctum');
        $seccion = $this->seccion();
        $etapaA = EtapaProductiva::factory()->create(['orden' => 1]);
        $etapaB = EtapaProductiva::factory()->create(['orden' => 2]);
        $unidadA = $this->unidad($seccion, '2.0000');
        $unidadB = $this->unidad($seccion, '3.0000');
        $unidadSinEtapa = $this->unidad($seccion, '1.0000');
        $this->vigente($unidadA, $etapaA);
        $this->vigente($unidadB, $etapaB);

        $this->getJson("/api/secciones/{$seccion->id}/etapas")
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.etapa_vigente.etapa_productiva_id', $etapaA->id)
            ->assertJsonPath('data.1.etapa_vigente.etapa_productiva_id', $etapaB->id)
            ->assertJsonPath('data.2.id', $unidadSinEtapa->id)
            ->assertJsonPath('data.2.etapa_vigente', null)
            ->assertJsonPath('seccion.area_unidades_sin_etapa', '1.0000');
    }

    public function test_secciones_por_etapa_no_duplica_seccion_y_muestra_sus_unidades(): void
    {
        $this->actingAs($this->usuario('consulta'), 'sanctum');
        $etapa = EtapaProductiva::factory()->create();
        $primeraSeccion = $this->seccion();
        $segundaSeccion = $this->seccion();

        $this->vigente($this->unidad($primeraSeccion, '2.0000'), $etapa);
        $this->vigente($this->unidad($primeraSeccion, '3.0000'), $etapa);
        $this->vigente($this->unidad($segundaSeccion, '1.0000'), $etapa);

        $this->getJson("/api/etapas-productivas/{$etapa->id}/secciones")
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonCount(2, 'data.0.unidades_en_etapa')
            ->assertJsonCount(1, 'data.1.unidades_en_etapa');
    }

    public function test_consultas_vigentes_excluyen_historial_finalizado(): void
    {
        $this->actingAs($this->usuario('consulta'), 'sanctum');
        $seccion = $this->seccion();
        $unidad = $this->unidad($seccion, '2.0000');
        $anterior = EtapaProductiva::factory()->create(['orden' => 1]);
        $actual = EtapaProductiva::factory()->create(['orden' => 2]);

        HistorialEtapa::factory()->create([
            'unidad_productiva_id' => $unidad->id,
            'etapa_productiva_id' => $anterior->id,
            'fecha_fin' => '2026-11-10',
            'estado' => 'finalizada',
        ]);
        $this->vigente($unidad, $actual);

        $this->getJson("/api/etapas-productivas/{$anterior->id}/secciones")
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
        $this->getJson("/api/etapas-productivas/{$actual->id}/secciones")
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
    }

    public function test_servicio_reutilizable_suma_areas_y_secciones_distintas(): void
    {
        $seccion = $this->seccion();
        $etapaA = EtapaProductiva::factory()->create(['orden' => 1]);
        $etapaB = EtapaProductiva::factory()->create(['orden' => 2]);
        $unidadA1 = $this->unidad($seccion, '2.0000');
        $unidadA2 = $this->unidad($seccion, '3.0000');
        $unidadB = $this->unidad($seccion, '1.0000');
        $this->unidad($seccion, '2.0000');
        $this->vigente($unidadA1, $etapaA);
        $this->vigente($unidadA2, $etapaA);
        $this->vigente($unidadB, $etapaB);

        $servicio = app(ConsultaProduccionPorEtapa::class);
        $resumen = $servicio->resumenPorEtapa();

        $this->assertSame(2, $resumen->count());
        $this->assertSame(2, $resumen[0]['cantidad_unidades']);
        $this->assertSame(1, $resumen[0]['cantidad_secciones']);
        $this->assertSame('5.0000', $resumen[0]['superficie_sembrada']);

        $this->assertSame([
            'area_sembrada_secciones' => '10.0000',
            'area_asignada_unidades' => '8.0000',
            'area_sin_asignar_unidades' => '2.0000',
            'area_unidades_con_etapa' => '6.0000',
            'area_unidades_sin_etapa' => '2.0000',
        ], $servicio->totalesAsignacion());
    }

    public function test_servicio_permite_filtrar_por_finca_y_lote(): void
    {
        $incluida = $this->seccion();
        $excluida = $this->seccion();
        $etapa = EtapaProductiva::factory()->create();
        $this->vigente($this->unidad($incluida, '2.0000'), $etapa);
        $this->vigente($this->unidad($excluida, '3.0000'), $etapa);

        $servicio = app(ConsultaProduccionPorEtapa::class);
        $porLote = $servicio->resumenPorEtapa(loteId: $incluida->lote_id);
        $porFinca = $servicio->resumenPorEtapa(fincaId: $incluida->lote->finca_id);

        $this->assertSame('2.0000', $porLote[0]['superficie_sembrada']);
        $this->assertSame('2.0000', $porFinca[0]['superficie_sembrada']);
    }

    public function test_consultas_requieren_autenticacion_y_permiten_rol_consulta(): void
    {
        $seccion = $this->seccion();
        $etapa = EtapaProductiva::factory()->create();

        $this->getJson("/api/secciones/{$seccion->id}/etapas")
            ->assertUnauthorized();
        $this->getJson("/api/etapas-productivas/{$etapa->id}/secciones")
            ->assertUnauthorized();

        $this->actingAs($this->usuario('consulta'), 'sanctum');
        $this->getJson("/api/secciones/{$seccion->id}/etapas")->assertOk();
        $this->getJson("/api/etapas-productivas/{$etapa->id}/secciones")->assertOk();
    }

    public function test_etapa_futura_se_reporta_programada_y_no_como_produccion_actual(): void
    {
        $this->actingAs($this->usuario('consulta'), 'sanctum');
        $unidad = $this->unidad($this->seccion(), '2.0000');
        $etapa = EtapaProductiva::factory()->create();
        HistorialEtapa::factory()->create([
            'unidad_productiva_id' => $unidad->id,
            'etapa_productiva_id' => $etapa->id,
            'fecha_inicio' => now()->addMonth()->toDateString(),
        ]);

        $this->getJson("/api/unidades-productivas/{$unidad->id}/etapa")
            ->assertOk()
            ->assertJsonPath('data.produccion_vigente', false)
            ->assertJsonPath('data.motivo_no_vigente', 'etapa_programada')
            ->assertJsonPath('data.etapa_vigente', null)
            ->assertJsonPath('data.etapa_programada.etapa_productiva_id', $etapa->id);
        $this->assertTrue(app(ConsultaProduccionPorEtapa::class)->resumenPorEtapa()->isEmpty());
    }

    public function test_transicion_futura_mantiene_la_etapa_actual_hasta_su_fecha_efectiva(): void
    {
        $this->travelTo('2026-12-01 08:00:00');
        $this->actingAs($this->usuario('administrador'), 'sanctum');
        $unidad = $this->unidad($this->seccion(), '2.0000');
        $actual = EtapaProductiva::factory()->create(['orden' => 1]);
        $futura = EtapaProductiva::factory()->create(['orden' => 2]);

        $this->patchJson("/api/unidades-productivas/{$unidad->id}/etapa", [
            'etapa_productiva_id' => $actual->id,
            'fecha_inicio' => '2026-11-02',
        ])->assertOk();
        $this->patchJson("/api/unidades-productivas/{$unidad->id}/etapa", [
            'etapa_productiva_id' => $futura->id,
            'fecha_inicio' => '2026-12-10',
        ])->assertOk();

        $this->getJson("/api/unidades-productivas/{$unidad->id}/etapa")
            ->assertOk()
            ->assertJsonPath('data.etapa_vigente.etapa_productiva_id', $actual->id)
            ->assertJsonPath('data.etapa_programada.etapa_productiva_id', $futura->id);
        $resumenAntes = app(ConsultaProduccionPorEtapa::class)->resumenPorEtapa();
        $this->assertSame($actual->id, $resumenAntes->sole()['etapa_productiva_id']);

        $this->travelTo('2026-12-10 08:00:00');
        $this->getJson("/api/unidades-productivas/{$unidad->id}/etapa")
            ->assertOk()
            ->assertJsonPath('data.etapa_vigente.etapa_productiva_id', $futura->id)
            ->assertJsonPath('data.etapa_programada', null);
        $resumenDespues = app(ConsultaProduccionPorEtapa::class)->resumenPorEtapa();
        $this->assertSame($futura->id, $resumenDespues->sole()['etapa_productiva_id']);
        $this->travelBack();
    }

    public function test_varias_transiciones_futuras_conservan_una_cola_temporal_coherente(): void
    {
        $this->travelTo('2026-12-01 08:00:00');
        $this->actingAs($this->usuario('administrador'), 'sanctum');
        $unidad = $this->unidad($this->seccion(), '2.0000');
        $etapas = collect([1, 2, 3])
            ->map(fn (int $orden) => EtapaProductiva::factory()->create(['orden' => $orden]));

        foreach ([
            [$etapas[0]->id, '2026-11-02'],
            [$etapas[1]->id, '2026-12-10'],
            [$etapas[2]->id, '2026-12-20'],
        ] as [$etapaId, $fecha]) {
            $this->patchJson("/api/unidades-productivas/{$unidad->id}/etapa", [
                'etapa_productiva_id' => $etapaId,
                'fecha_inicio' => $fecha,
            ])->assertOk();
        }

        $this->getJson("/api/unidades-productivas/{$unidad->id}/etapa")
            ->assertOk()
            ->assertJsonPath('data.etapa_vigente.etapa_productiva_id', $etapas[0]->id)
            ->assertJsonPath('data.etapa_programada.etapa_productiva_id', $etapas[1]->id)
            ->assertJsonPath('data.etapas_programadas.0.etapa_productiva_id', $etapas[1]->id)
            ->assertJsonPath('data.etapas_programadas.0.fecha_fin', '2026-12-20')
            ->assertJsonPath('data.etapas_programadas.1.etapa_productiva_id', $etapas[2]->id);
        $this->getJson("/api/unidades-productivas/{$unidad->id}/historial")
            ->assertOk()->assertJsonPath('meta.total', 3);

        $this->travelTo('2026-12-15 08:00:00');
        $this->getJson("/api/unidades-productivas/{$unidad->id}/etapa")
            ->assertOk()
            ->assertJsonPath('data.etapa_vigente.etapa_productiva_id', $etapas[1]->id)
            ->assertJsonPath('data.etapa_programada.etapa_productiva_id', $etapas[2]->id);
        $this->assertSame(
            $etapas[1]->id,
            app(ConsultaProduccionPorEtapa::class)->resumenPorEtapa()->sole()['etapa_productiva_id']
        );
        $this->travelBack();
    }

    public function test_inactividad_conserva_area_e_historial_pero_excluye_produccion_actual(): void
    {
        $this->actingAs($this->usuario('consulta'), 'sanctum');
        $seccion = $this->seccion();
        $unidad = $this->unidad($seccion, '2.0000');
        $etapa = EtapaProductiva::factory()->create();
        $this->vigente($unidad, $etapa);
        $unidad->update(['estado' => 'inactiva']);

        $this->getJson("/api/unidades-productivas/{$unidad->id}/etapa")
            ->assertOk()
            ->assertJsonPath('data.produccion_vigente', false)
            ->assertJsonPath('data.motivo_no_vigente', 'unidad_o_jerarquia_inactiva')
            ->assertJsonPath('data.etapa_vigente', null);
        $this->getJson("/api/unidades-productivas/{$unidad->id}/historial")
            ->assertOk()->assertJsonPath('meta.total', 1);
        $this->assertSame('2.0000', app(ConsultaProduccionPorEtapa::class)->totalesAsignacion()['area_asignada_unidades']);
        $this->assertTrue(app(ConsultaProduccionPorEtapa::class)->resumenPorEtapa()->isEmpty());
    }

    public function test_seeder_f4_es_idempotente_y_crea_escenario_demostrable(): void
    {
        $this->seed(F4DemoSeeder::class);
        $this->seed(F4DemoSeeder::class);

        $seccion = Seccion::where('codigo', 'SEC-F4-DEMO')->firstOrFail();
        $this->assertSame(4, $seccion->unidadesProductivas()->count());
        $this->assertSame(4, HistorialEtapa::whereHas('unidadProductiva', fn ($consulta) => $consulta->where('seccion_id', $seccion->id))->count());
        $this->assertSame('6.5000', number_format((float) $seccion->unidadesProductivas()->sum('superficie_sembrada'), 4, '.', ''));
        $this->assertSame('10.0000', $seccion->area_sembrada);
    }
}
