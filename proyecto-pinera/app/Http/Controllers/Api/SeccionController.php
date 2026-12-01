<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSeccionRequest;
use App\Http\Requests\UpdateSeccionAreasRequest;
use App\Http\Requests\UpdateSeccionRequest;
use App\Http\Resources\SeccionResource;
use App\Models\Finca;
use App\Models\Lote;
use App\Models\Seccion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SeccionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Seccion::class);

        $datos = $request->validate([
            'condicion' => [
                'sometimes',
                'required',
                Rule::in([
                    'sin_preparar',
                    'preparada',
                    'sembrada',
                    'disponible',
                ]),
            ],
        ]);

        $consulta = Seccion::whereHas('lote.finca');

        switch ($datos['condicion'] ?? null) {
            case 'sin_preparar':
                $consulta->where('area_sin_preparar', '>', 0);
                break;

            case 'preparada':
                $consulta->where('area_preparada', '>', 0);
                break;

            case 'sembrada':
                $consulta->where('area_sembrada', '>', 0);
                break;

            case 'disponible':
                $consulta->whereRaw(
                    'ROUND(area_total - area_sin_preparar
                - area_preparada - area_sembrada, 4) > 0'
                );
                break;
        }

        return SeccionResource::collection(
            $consulta->orderBy('id')
                ->paginate(15)
                ->appends($datos)
        );
    }

    public function indexPorLote(Lote $lote): AnonymousResourceCollection
    {
        Gate::authorize('view', $lote);
        Gate::authorize('viewAny', Seccion::class);

        abort_unless($lote->finca()->exists(), 404);

        return SeccionResource::collection(
            $lote->secciones()->orderBy('id')->paginate(15)
        );
    }

    public function store(
        StoreSeccionRequest $request
    ): SeccionResource {
        Gate::authorize('create', Seccion::class);

        $seccion = DB::transaction(function () use ($request) {
            $datos = $request->validated();

            $lote = $this->obtenerLoteBloqueado($datos['lote_id']);

            $this->validarLoteActivo($lote);

            $this->validarArea($lote, $datos['area_total']);

            return $lote->secciones()->create($datos);
        });

        return new SeccionResource($seccion);
    }

    public function show(Seccion $seccion): SeccionResource
    {
        Gate::authorize('view', $seccion);

        abort_unless(
            $seccion->whereHas('lote.finca')
                ->whereKey($seccion->id)
                ->exists(),
            404
        );

        return new SeccionResource($seccion);
    }

    public function update(
        UpdateSeccionRequest $request,
        Seccion $seccion
    ): SeccionResource {
        Gate::authorize('update', $seccion);

        $seccion = DB::transaction(function () use ($request, $seccion) {
            $lote = $this->obtenerLoteBloqueado($seccion->lote_id);

            $seccion = Seccion::query()
                ->lockForUpdate()
                ->findOrFail($seccion->id);

            $this->validarLoteActivo($lote);

            $datos = $request->validated();

            unset($datos['lote_id']);

            if (isset($datos['area_total'])) {
                $areaClasificada =
                    (int) round((float) $seccion->area_sin_preparar * 10000) +
                    (int) round((float) $seccion->area_preparada * 10000) +
                    (int) round((float) $seccion->area_sembrada * 10000);

                $areaNueva = (int) round(
                    (float) $datos['area_total'] * 10000
                );

                if ($areaNueva < $areaClasificada) {
                    throw ValidationException::withMessages([
                        'area_total' => [
                            'El área total no puede ser menor que la superficie clasificada.',
                        ],
                    ]);
                }
            }

            $this->validarArea(
                $lote,
                $datos['area_total'] ?? $seccion->area_total,
                $seccion->id
            );

            $seccion->update($datos);

            return $seccion;
        });

        return new SeccionResource($seccion);
    }

    public function destroy(Seccion $seccion): Response
    {
        Gate::authorize('delete', $seccion);

        DB::transaction(function () use ($seccion) {
            $this->obtenerLoteBloqueado($seccion->lote_id);

            $seccion = Seccion::query()
                ->lockForUpdate()
                ->findOrFail($seccion->id);

            if ($seccion->unidadesProductivas()->exists()) {
                throw ValidationException::withMessages([
                    'seccion' => [
                        'No se puede eliminar una sección que tiene unidades productivas asociadas.',
                    ],
                ]);
            }

            $seccion->delete();
        });

        return response()->noContent();
    }

    public function areas(Seccion $seccion): SeccionResource
    {
        Gate::authorize('view', $seccion);

        abort_unless(
            $seccion->whereHas('lote.finca')
                ->whereKey($seccion->id)
                ->exists(),
            404
        );

        return new SeccionResource($seccion);
    }

    public function actualizarAreas(
        UpdateSeccionAreasRequest $request,
        Seccion $seccion
    ): SeccionResource {
        $seccion = DB::transaction(function () use ($request, $seccion) {

            $lote = $this->obtenerLoteBloqueado($seccion->lote_id);

            $this->validarLoteActivo($lote);

            $seccion = Seccion::query()
                ->lockForUpdate()
                ->findOrFail($seccion->id);
            if ($seccion->estado !== 'activa') {
                throw ValidationException::withMessages([
                    'seccion' => [
                        'La sección debe estar activa para actualizar sus áreas.',
                    ],
                ]);
            }

            $datos = $request->validated();

            $areaClasificada =
                (int) round((float) $datos['area_sin_preparar'] * 10000) +
                (int) round((float) $datos['area_preparada'] * 10000) +
                (int) round((float) $datos['area_sembrada'] * 10000);

            $areaTotal = (int) round(
                (float) $seccion->area_total * 10000
            );

            $areaUnidades = (int) round(
                (float) $seccion->unidadesProductivas()
                    ->sum('superficie_sembrada') * 10000
            );

            $areaSembrada = (int) round(
                (float) $datos['area_sembrada'] * 10000
            );

            if ($areaSembrada < $areaUnidades) {
                throw ValidationException::withMessages([
                    'area_sembrada' => [
                        'El área sembrada no puede ser menor que la superficie asignada a unidades productivas.',
                    ],
                ]);
            }

            if ($areaClasificada > $areaTotal) {
                throw ValidationException::withMessages([
                    'areas' => [
                        'La suma de las áreas clasificadas no puede superar el área total de la sección.',
                    ],
                ]);
            }

            $seccion->update($datos);

            return $seccion;
        });

        return new SeccionResource($seccion);
    }

    private function obtenerLoteBloqueado(int $loteId): Lote
    {
        $lote = Lote::findOrFail($loteId);

        Finca::query()
            ->lockForUpdate()
            ->findOrFail($lote->finca_id);

        return Lote::query()
            ->lockForUpdate()
            ->findOrFail($loteId);
    }

    private function validarLoteActivo(Lote $lote): void
    {
        if (
            $lote->estado !== 'activo' ||
            $lote->finca?->estado !== 'activa'
        ) {
            throw ValidationException::withMessages([
                'lote_id' => [
                    'El lote y la finca deben estar activos.',
                ],
            ]);
        }
    }

    private function validarArea(
        Lote $lote,
        int|float|string $area,
        ?int $seccionId = null
    ): void {
        $consulta = $lote->secciones();

        if ($seccionId !== null) {
            $consulta->where('id', '!=', $seccionId);
        }

        $areaOcupada = (int) round(
            (float) $consulta->sum('area_total') * 10000
        );

        $areaSolicitada = (int) round((float) $area * 10000);

        $areaTotal = (int) round(
            (float) $lote->area_total * 10000
        );

        if ($areaOcupada + $areaSolicitada > $areaTotal) {
            throw ValidationException::withMessages([
                'area_total' => [
                    'La suma de las áreas de las secciones no puede superar el área total del lote.',
                ],
            ]);
        }
    }
}
