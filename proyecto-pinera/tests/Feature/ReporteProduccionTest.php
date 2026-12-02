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
use Tests\TestCase;

class ReporteProduccionTest extends TestCase
{
    use RefreshDatabase;

    private function consulta(): void
    {
        $usuario = User::factory()->create();
        $usuario->forceFill(['rol' => 'consulta'])->save();
        $this->actingAs($usuario, 'sanctum');
    }

    public function test_produccion_distingue_etapas_y_superficies_inactivas(): void
    {
        $this->travelTo('2026-12-01 12:00:00');
        $this->consulta();
        $finca = Finca::factory()->create(['estado' => 'activa']);
        $lote = Lote::factory()->create(['finca_id' => $finca->id, 'estado' => 'activo']);
        $seccion = Seccion::factory()->create(['lote_id' => $lote->id, 'estado' => 'activa', 'area_total' => 20, 'area_sembrada' => 10]);
        $etapas = EtapaProductiva::factory()->count(2)->sequence(['orden' => 1], ['orden' => 2])->create();

        foreach ([[2, 0, 'activa'], [1.5, 0, 'activa'], [2, 1, 'activa'], [1, null, 'inactiva']] as [$area, $etapa, $estado]) {
            $unidad = UnidadProductiva::factory()->create(['seccion_id' => $seccion->id, 'superficie_sembrada' => $area, 'estado' => $estado]);
            if ($etapa !== null) {
                HistorialEtapa::factory()->create(['unidad_productiva_id' => $unidad->id, 'etapa_productiva_id' => $etapas[$etapa]->id, 'fecha_inicio' => '2026-11-01', 'fecha_fin' => null]);
            }
        }

        $this->getJson("/api/reportes/produccion-por-etapa?finca_id={$finca->id}&lote_id={$lote->id}")
            ->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.cantidad_unidades', 2)
            ->assertJsonPath('data.0.cantidad_secciones', 1)
            ->assertJsonPath('data.0.superficie_sembrada', '3.5000')
            ->assertJsonPath('data.1.cantidad_secciones', 1)
            ->assertJsonPath('data.1.superficie_sembrada', '2.0000')
            ->assertJsonPath('totales.area_sembrada_secciones', '10.0000')
            ->assertJsonPath('totales.area_asignada_unidades', '6.5000')
            ->assertJsonPath('totales.area_sin_asignar_unidades', '3.5000')
            ->assertJsonPath('totales.area_unidades_con_etapa', '5.5000')
            ->assertJsonPath('totales.area_unidades_sin_etapa', '1.0000');
    }

    public function test_seguridad_filtros_y_respuesta_vacia(): void
    {
        $this->getJson('/api/reportes/produccion-por-etapa')->assertUnauthorized();
        $this->consulta();
        $finca = Finca::factory()->create();
        $otroLote = Lote::factory()->create();
        $this->getJson('/api/reportes/produccion-por-etapa')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/reportes/produccion-por-etapa?finca_id=abc')->assertUnprocessable();
        $this->getJson('/api/reportes/produccion-por-etapa?finca_id=99999')->assertUnprocessable();
        $this->getJson("/api/reportes/produccion-por-etapa?finca_id={$finca->id}&lote_id={$otroLote->id}")->assertUnprocessable();
    }

    public function test_etapa_programada_entra_en_vigencia_en_su_fecha(): void
    {
        $this->travelTo('2026-12-01 12:00:00');
        $this->consulta();
        $finca = Finca::factory()->create(['estado' => 'activa']);
        $lote = Lote::factory()->create(['finca_id' => $finca->id, 'estado' => 'activo']);
        $seccion = Seccion::factory()->create(['lote_id' => $lote->id, 'estado' => 'activa', 'area_sembrada' => 2]);
        $unidad = UnidadProductiva::factory()->create(['seccion_id' => $seccion->id, 'estado' => 'activa', 'superficie_sembrada' => 2]);
        $etapa = EtapaProductiva::factory()->create();
        HistorialEtapa::factory()->create(['unidad_productiva_id' => $unidad->id, 'etapa_productiva_id' => $etapa->id, 'fecha_inicio' => '2026-12-10', 'fecha_fin' => null]);
        $this->getJson('/api/reportes/produccion-por-etapa')->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('totales.area_unidades_sin_etapa', '2.0000');
        $this->travelTo('2026-12-10 12:00:00');
        $this->getJson('/api/reportes/produccion-por-etapa')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('totales.area_unidades_con_etapa', '2.0000');
    }

    public function test_limites_temporales_inicio_inclusivo_fin_exclusivo(): void
    {
        $this->travelTo('2026-12-09 12:00:00');
        $this->consulta();
        $finca = Finca::factory()->create(['estado' => 'activa']);
        $lote = Lote::factory()->create(['finca_id' => $finca->id, 'estado' => 'activo']);
        $seccion = Seccion::factory()->create(['lote_id' => $lote->id, 'estado' => 'activa', 'area_sembrada' => 2]);
        $unidad = UnidadProductiva::factory()->create(['seccion_id' => $seccion->id, 'estado' => 'activa', 'superficie_sembrada' => 2]);
        $anterior = EtapaProductiva::factory()->create(['orden' => 1]);
        $siguiente = EtapaProductiva::factory()->create(['orden' => 2]);
        HistorialEtapa::factory()->create(['unidad_productiva_id' => $unidad->id, 'etapa_productiva_id' => $anterior->id, 'fecha_inicio' => '2026-11-01', 'fecha_fin' => '2026-12-10', 'estado' => 'finalizada']);
        HistorialEtapa::factory()->create(['unidad_productiva_id' => $unidad->id, 'etapa_productiva_id' => $siguiente->id, 'fecha_inicio' => '2026-12-10', 'fecha_fin' => null, 'estado' => 'vigente']);
        $this->getJson('/api/reportes/produccion-por-etapa')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.etapa_productiva_id', $anterior->id);
        $this->travelTo('2026-12-10 00:00:00');
        $this->getJson('/api/reportes/produccion-por-etapa')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.etapa_productiva_id', $siguiente->id)->assertJsonPath('totales.area_unidades_con_etapa', '2.0000');
        $lote->update(['estado' => 'inactivo']);
        $this->getJson('/api/reportes/produccion-por-etapa')->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('totales.area_unidades_sin_etapa', '2.0000');
    }

    public function test_filtros_de_registros_eliminados_son_invalidos(): void
    {
        $this->consulta();
        $finca = Finca::factory()->create();
        $lote = Lote::factory()->create(['finca_id' => $finca->id]);
        $lote->delete();
        $this->getJson("/api/reportes/produccion-por-etapa?lote_id={$lote->id}")->assertUnprocessable()->assertJsonValidationErrors('lote_id');
        $finca->delete();
        $this->getJson("/api/reportes/produccion-por-etapa?finca_id={$finca->id}")->assertUnprocessable()->assertJsonValidationErrors('finca_id');
    }
}
