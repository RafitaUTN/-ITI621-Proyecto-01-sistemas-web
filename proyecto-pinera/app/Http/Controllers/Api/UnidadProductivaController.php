<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUnidadProductivaRequest;
use App\Http\Resources\UnidadProductivaResource;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use App\Services\RegistrarUnidadProductiva;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class UnidadProductivaController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', UnidadProductiva::class);

        return UnidadProductivaResource::collection(
            UnidadProductiva::query()
                ->whereHas('seccion.lote.finca')
                ->orderBy('id')
                ->paginate(15)
        );
    }

    public function store(
        StoreUnidadProductivaRequest $request,
        RegistrarUnidadProductiva $registrarUnidad
    ): UnidadProductivaResource {
        Gate::authorize('create', UnidadProductiva::class);

        return new UnidadProductivaResource(
            $registrarUnidad->registrar($request->validated())
        );
    }

    public function show(
        UnidadProductiva $unidadProductiva
    ): UnidadProductivaResource {
        Gate::authorize('view', $unidadProductiva);

        abort_unless(
            $unidadProductiva->whereHas('seccion.lote.finca')
                ->whereKey($unidadProductiva->id)
                ->exists(),
            404
        );

        return new UnidadProductivaResource($unidadProductiva);
    }

    public function indexPorSeccion(
        Seccion $seccion
    ): AnonymousResourceCollection {
        Gate::authorize('view', $seccion);
        Gate::authorize('viewAny', UnidadProductiva::class);

        abort_unless(
            $seccion->whereHas('lote.finca')
                ->whereKey($seccion->id)
                ->exists(),
            404
        );

        return UnidadProductivaResource::collection(
            $seccion->unidadesProductivas()->orderBy('id')->paginate(15)
        );
    }
}
