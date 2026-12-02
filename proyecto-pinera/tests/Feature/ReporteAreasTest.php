<?php

namespace Tests\Feature;

use App\Models\Finca;
use App\Models\Lote;
use App\Models\Seccion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReporteAreasTest extends TestCase
{
    use RefreshDatabase;

    public function test_consultas_del_reporte_no_crecen_por_finca_o_lote(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['rol' => 'consulta'])->save();
        $this->actingAs($user, 'sanctum');
        for ($i = 0; $i < 3; $i++) {
            $finca = Finca::factory()->create();
            for ($j = 0; $j < 2; $j++) {
                $lote = Lote::factory()->create(['finca_id' => $finca->id]);
                Seccion::factory()->create(['lote_id' => $lote->id]);
            }
        }
        DB::flushQueryLog();
        DB::enableQueryLog();
        $respuesta = $this->getJson('/api/reportes/areas-por-finca')->assertOk()->assertJsonCount(3, 'data');
        $cantidad = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertLessThanOrEqual(3, $cantidad);
        foreach ($respuesta->json('data') as $finca) {
            $f3Finca = $this->getJson("/api/fincas/{$finca['finca_id']}/areas")->assertOk()->json('data');
            unset($f3Finca['finca_id'], $f3Finca['nombre']);
            $this->assertSame($f3Finca, $finca['resumen']);
            foreach ($finca['lotes'] as $lote) {
                $f3Lote = $this->getJson("/api/lotes/{$lote['lote_id']}/areas")->assertOk()->json('data');
                unset($f3Lote['lote_id'], $f3Lote['nombre']);
                $this->assertSame($f3Lote, $lote['resumen']);
            }
        }
    }

    public function test_reportes_y_contratos_f3_con_superficies_conocidas(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['rol' => 'consulta'])->save();
        $this->actingAs($user, 'sanctum');
        $finca = Finca::factory()->create(['area_total' => 100]);
        $lote = Lote::factory()->create(['finca_id' => $finca->id, 'area_total' => 50]);
        Seccion::factory()->create(['lote_id' => $lote->id, 'area_total' => 20, 'area_sin_preparar' => 3, 'area_preparada' => 4, 'area_sembrada' => 5]);
        $resumen = ['area_total' => '50.0000', 'area_total_secciones' => '20.0000', 'area_sin_preparar' => '3.0000', 'area_preparada' => '4.0000', 'area_sembrada' => '5.0000', 'area_disponible' => '8.0000', 'area_sin_asignar_a_secciones' => '30.0000', 'cantidad_secciones' => 1, 'unidad' => 'hectareas'];
        $this->getJson("/api/lotes/{$lote->id}/areas")->assertOk()->assertExactJson(['data' => ['lote_id' => $lote->id, 'nombre' => $lote->nombre, ...$resumen]]);
        $resumen['area_total'] = '100.0000';
        $resumen['area_sin_asignar_a_secciones'] = '80.0000';
        $this->getJson("/api/fincas/{$finca->id}/areas")->assertOk()->assertExactJson(['data' => ['finca_id' => $finca->id, 'nombre' => $finca->nombre, ...$resumen]]);
        $this->getJson("/api/fincas/{$finca->id}/resumen")->assertOk()->assertJsonPath('data.resumen.area_disponible', '8.0000')->assertJsonPath('data.lotes.0.secciones.0.area_sembrada', '5.0000');
        $this->getJson('/api/reportes/areas-por-finca')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/fincas/99999/resumen')->assertNotFound();
    }

    public function test_reportes_rechazan_usuario_autenticado_sin_permiso(): void
    {
        Cache::flush();
        $user = User::factory()->create();
        $user->forceFill(['rol' => 'sin_permiso'])->save();
        $this->actingAs($user, 'sanctum');
        $finca = Finca::factory()->create();
        foreach (['/api/reportes/areas-por-finca', '/api/reportes/produccion-por-etapa', "/api/fincas/{$finca->id}/resumen"] as $ruta) {
            $this->getJson($ruta)->assertForbidden();
        }
    }

    public function test_limite_de_reportes_por_usuario_da_429_solo_despues_de_sesenta_solicitudes(): void
    {
        Cache::flush();
        $user = User::factory()->create();
        $user->forceFill(['rol' => 'consulta'])->save();
        $this->actingAs($user, 'sanctum');
        try {
            for ($i = 0; $i < 60; $i++) {
                $this->getJson('/api/reportes/areas-por-finca')->assertOk();
            }
            $this->getJson('/api/reportes/areas-por-finca')->assertTooManyRequests()->assertHeader('Retry-After');
        } finally {
            Cache::flush();
        }
    }

    public function test_jerarquias_vacias_inactivas_y_eliminadas(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['rol' => 'consulta'])->save();
        $this->actingAs($user, 'sanctum');
        $finca = Finca::factory()->create(['estado' => 'inactiva', 'area_total' => 100]);
        $lote = Lote::factory()->create(['finca_id' => $finca->id, 'estado' => 'inactivo', 'area_total' => 30]);
        Seccion::factory()->create(['lote_id' => $lote->id, 'estado' => 'inactiva', 'area_total' => 10, 'area_sin_preparar' => 2, 'area_preparada' => 1, 'area_sembrada' => 3]);
        $eliminada = Seccion::factory()->create(['lote_id' => $lote->id, 'area_total' => 5]);
        $eliminada->delete();
        $loteEliminado = Lote::factory()->create(['finca_id' => $finca->id]);
        Seccion::factory()->create(['lote_id' => $loteEliminado->id, 'area_total' => 20]);
        $loteEliminado->delete();
        $vacia = Finca::factory()->create(['area_total' => 50]);
        $borrada = Finca::factory()->create();
        $borrada->delete();

        $this->getJson("/api/fincas/{$finca->id}/resumen")->assertOk()
            ->assertJsonPath('data.resumen.area_total_secciones', '10.0000')
            ->assertJsonPath('data.resumen.area_disponible', '4.0000')
            ->assertJsonCount(1, 'data.lotes')->assertJsonCount(1, 'data.lotes.0.secciones');
        $this->getJson("/api/fincas/{$vacia->id}/resumen")->assertOk()
            ->assertJsonPath('data.resumen.area_sin_asignar_a_secciones', '50.0000')
            ->assertJsonPath('data.resumen.area_disponible', '0.0000')->assertJsonCount(0, 'data.lotes');
        $this->getJson("/api/fincas/{$borrada->id}/resumen")->assertNotFound();
        $this->getJson('/api/reportes/areas-por-finca')->assertOk()->assertJsonCount(2, 'data');
    }
}
