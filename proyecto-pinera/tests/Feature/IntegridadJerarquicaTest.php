<?php

namespace Tests\Feature;

use App\Models\Finca;
use App\Models\Lote;
use App\Models\Seccion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IntegridadJerarquicaTest extends TestCase
{
    use RefreshDatabase;

    private function autenticar(): void
    {
        $user = User::factory()->create([
            'rol' => 'administrador',
        ]);

        $this->actingAs($user, 'sanctum');
    }

    private function crearJerarquia(): array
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

        $seccion = Seccion::factory()->create([
            'lote_id' => $lote->id,
            'estado' => 'activa',
            'area_total' => '20.0000',
        ]);

        return [$finca, $lote, $seccion];
    }

    public function test_no_eliminar_finca_con_lotes(): void
    {
        $this->autenticar();

        [$finca, $lote, $seccion] = $this->crearJerarquia();

        $this->deleteJson("/api/fincas/{$finca->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('finca');

        $this->assertNotSoftDeleted($finca);
    }

    public function test_no_eliminar_lote_con_secciones(): void
    {
        $this->autenticar();

        [$finca, $lote, $seccion] = $this->crearJerarquia();

        $this->deleteJson("/api/lotes/{$lote->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lote');

        $this->assertNotSoftDeleted($lote);
    }

    public function test_no_reducir_finca_por_debajo_de_sus_lotes(): void
    {
        $this->autenticar();

        [$finca, $lote, $seccion] = $this->crearJerarquia();

        $this->patchJson("/api/fincas/{$finca->id}", [
            'area_total' => '25.0000',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('area_total');

        $this->assertEquals(
            '100.0000',
            $finca->fresh()->area_total
        );
    }

    public function test_no_reducir_lote_por_debajo_de_sus_secciones(): void
    {
        $this->autenticar();

        [$finca, $lote, $seccion] = $this->crearJerarquia();

        $this->patchJson("/api/lotes/{$lote->id}", [
            'area_total' => '15.0000',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('area_total');

        $this->assertEquals(
            '30.0000',
            $lote->fresh()->area_total
        );
    }

    public function test_eliminacion_en_orden_jerarquico(): void
    {
        $this->autenticar();

        [$finca, $lote, $seccion] = $this->crearJerarquia();

        $this->deleteJson("/api/secciones/{$seccion->id}")
            ->assertNoContent();

        $this->deleteJson("/api/lotes/{$lote->id}")
            ->assertNoContent();

        $this->deleteJson("/api/fincas/{$finca->id}")
            ->assertNoContent();

        $this->assertSoftDeleted($seccion);
        $this->assertSoftDeleted($lote);
        $this->assertSoftDeleted($finca);
    }
}
