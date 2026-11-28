<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLoteRequest;
use App\Http\Requests\UpdateLoteRequest;
use App\Http\Resources\LoteResource;
use App\Models\Finca;
use App\Models\Lote;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class LoteController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Lote::class);

        return LoteResource::collection(
            Lote::whereHas('finca')->orderBy('id')->paginate(15)
        );
    }

    public function indexPorFinca(Finca $finca): AnonymousResourceCollection
    {
        Gate::authorize('view', $finca);
        Gate::authorize('viewAny', Lote::class);

        return LoteResource::collection(
            $finca->lotes()->orderBy('id')->paginate(15)
        );
    }

    public function store(
        StoreLoteRequest $request,
        Finca $finca
    ): LoteResource {
        Gate::authorize('create', Lote::class);

        $lote = DB::transaction(function () use ($request, $finca) {
            $finca = Finca::query()
                ->lockForUpdate()
                ->findOrFail($finca->id);

            $this->validarFincaActiva($finca);

            $datos = $request->validated();

            $this->validarArea($finca, $datos['area_total']);

            return $finca->lotes()->create($datos);
        });

        return new LoteResource($lote);
    }

    public function show(Lote $lote): LoteResource
    {
        Gate::authorize('view', $lote);

        abort_unless($lote->finca()->exists(), 404);

        return new LoteResource($lote);
    }

    public function update(
        UpdateLoteRequest $request,
        Lote $lote
    ): LoteResource {
        Gate::authorize('update', $lote);

        $lote = DB::transaction(function () use ($request, $lote) {
            $finca = Finca::query()
                ->lockForUpdate()
                ->findOrFail($lote->finca_id);

            $lote = Lote::query()
                ->lockForUpdate()
                ->findOrFail($lote->id);

            $this->validarFincaActiva($finca);

            $datos = $request->validated();

            if (isset($datos['area_total'])) {
                $areaOcupada = (int) round(
                    (float) $lote->secciones()->sum('area_total') * 10000
                );

                $areaNueva = (int) round(
                    (float) $datos['area_total'] * 10000
                );

                if ($areaNueva < $areaOcupada) {
                    throw ValidationException::withMessages([
                        'area_total' => [
                            'El area del lote no puede ser menor que el area total de sus secciones.',
                        ],
                    ]);
                }
            }

            $this->validarArea(
                $finca,
                $datos['area_total'] ?? $lote->area_total,
                $lote->id
            );

            $lote->update($datos);

            return $lote;
        });

        return new LoteResource($lote);
    }

    public function destroy(Lote $lote): Response
    {
        Gate::authorize('delete', $lote);

        DB::transaction(function () use ($lote) {
            Finca::query()
                ->lockForUpdate()
                ->findOrFail($lote->finca_id);

            $lote = Lote::query()
                ->lockForUpdate()
                ->findOrFail($lote->id);

            if ($lote->secciones()->exists()) {
                throw ValidationException::withMessages([
                    'lote' => [
                        'No se puede eliminar un lote que tiene secciones asociadas.',
                    ],
                ]);
            }

            $lote->delete();
        });

        return response()->noContent();
    }

    private function validarFincaActiva(Finca $finca): void
    {
        if ($finca->estado !== 'activa') {
            throw ValidationException::withMessages([
                'finca_id' => [
                    'La finca debe estar activa.',
                ],
            ]);
        }
    }

    private function validarArea(
        Finca $finca,
        int|float|string $area,
        ?int $loteId = null
    ): void {
        $consulta = $finca->lotes();

        if ($loteId !== null) {
            $consulta->where('id', '!=', $loteId);
        }

        $areaOcupada = (int) round(
            (float) $consulta->sum('area_total') * 10000
        );

        $areaSolicitada = (int) round((float) $area * 10000);

        $areaDisponible = (int) round(
            (float) $finca->area_total * 10000
        );

        if ($areaOcupada + $areaSolicitada > $areaDisponible) {
            throw ValidationException::withMessages([
                'area_total' => [
                    'La suma de las áreas de los lotes no puede superar el área total de la finca.',
                ],
            ]);
        }
    }
}
