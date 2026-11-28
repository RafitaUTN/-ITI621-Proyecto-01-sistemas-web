<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFincaRequest;
use App\Http\Requests\UpdateFincaRequest;
use App\Http\Resources\FincaResource;
use App\Models\Finca;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class FincaController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Finca::class);

        return FincaResource::collection(Finca::orderBy('id')->paginate(15));
    }

    public function store(StoreFincaRequest $request): FincaResource
    {
        Gate::authorize('create', Finca::class);

        return new FincaResource(Finca::create($request->validated()));
    }

    public function show(Finca $finca): FincaResource
    {
        Gate::authorize('view', $finca);

        return new FincaResource($finca);
    }

    public function update(
        UpdateFincaRequest $request,
        Finca $finca
    ): FincaResource {
        Gate::authorize('update', $finca);

        $finca = DB::transaction(function () use ($request, $finca) {
            $finca = Finca::query()
                ->lockForUpdate()
                ->findOrFail($finca->id);

            $datos = $request->validated();

            if (isset($datos['area_total'])) {
                $areaOcupada = (int) round(
                    (float) $finca->lotes()->sum('area_total') * 10000
                );

                $areaNueva = (int) round(
                    (float) $datos['area_total'] * 10000
                );

                if ($areaNueva < $areaOcupada) {
                    throw ValidationException::withMessages([
                        'area_total' => [
                            'El area de la finca no puede ser menor que el area total de sus lotes.',
                        ],
                    ]);
                }
            }

            $finca->update($datos);

            return $finca;
        });

        return new FincaResource($finca);
    }

    public function destroy(Finca $finca): Response
    {
        Gate::authorize('delete', $finca);

        DB::transaction(function () use ($finca) {
            $finca = Finca::query()
                ->lockForUpdate()
                ->findOrFail($finca->id);

            if ($finca->lotes()->exists()) {
                throw ValidationException::withMessages([
                    'finca' => [
                        'No se puede eliminar una finca que tiene lotes asociados.',
                    ],
                ]);
            }

            $finca->delete();
        });

        return response()->noContent();
    }
}
