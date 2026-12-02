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

class ReporteIntegralTest extends TestCase
{
    use RefreshDatabase;

    public function test_tres_reportes_coinciden_para_una_jerarquia_productiva(): void
    {
        $this->travelTo('2026-12-01 12:00:00');
        $usuario = User::factory()->create();
        $usuario->forceFill(['rol' => 'consulta'])->save();
        $this->actingAs($usuario, 'sanctum');
        $finca = Finca::factory()->create(['estado' => 'activa', 'area_total' => 30]);
        $lote = Lote::factory()->create(['finca_id' => $finca->id, 'estado' => 'activo', 'area_total' => 20]);
        $seccion = Seccion::factory()->create(['lote_id' => $lote->id, 'estado' => 'activa', 'area_total' => 12, 'area_sin_preparar' => 2, 'area_preparada' => 1, 'area_sembrada' => 6]);
        $etapa = EtapaProductiva::factory()->create();
        $unidad = UnidadProductiva::factory()->create(['seccion_id' => $seccion->id, 'estado' => 'activa', 'superficie_sembrada' => 4]);
        HistorialEtapa::factory()->create(['unidad_productiva_id' => $unidad->id, 'etapa_productiva_id' => $etapa->id, 'fecha_inicio' => '2026-11-01', 'fecha_fin' => null]);

        $this->getJson("/api/fincas/{$finca->id}/resumen")->assertOk()
            ->assertJsonPath('data.resumen.area_total', '30.0000')
            ->assertJsonPath('data.resumen.area_disponible', '3.0000')
            ->assertJsonPath('data.lotes.0.resumen.area_total', '20.0000')
            ->assertJsonPath('data.lotes.0.secciones.0.area_sembrada', '6.0000');
        $this->getJson('/api/reportes/areas-por-finca')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.resumen.area_preparada', '1.0000')
            ->assertJsonPath('data.0.resumen.area_sin_preparar', '2.0000');
        $this->getJson("/api/reportes/produccion-por-etapa?finca_id={$finca->id}&lote_id={$lote->id}")->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.cantidad_secciones', 1)
            ->assertJsonPath('data.0.superficie_sembrada', '4.0000')
            ->assertJsonPath('totales.area_sembrada_secciones', '6.0000')
            ->assertJsonPath('totales.area_sin_asignar_unidades', '2.0000');
    }
}
