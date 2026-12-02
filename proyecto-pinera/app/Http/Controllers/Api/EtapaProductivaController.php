<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEtapaProductivaRequest;
use App\Http\Requests\UpdateEtapaProductivaRequest;
use App\Http\Resources\EtapaProductivaResource;
use App\Models\EtapaProductiva;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class EtapaProductivaController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', EtapaProductiva::class);

        return EtapaProductivaResource::collection(
            EtapaProductiva::query()
                ->orderBy('orden')
                ->orderBy('id')
                ->paginate(15)
        );
    }

    public function store(
        StoreEtapaProductivaRequest $request
    ): EtapaProductivaResource {
        Gate::authorize('create', EtapaProductiva::class);

        return new EtapaProductivaResource(
            EtapaProductiva::create($request->validated())
        );
    }

    public function show(
        EtapaProductiva $etapaProductiva
    ): EtapaProductivaResource {
        Gate::authorize('view', $etapaProductiva);

        return new EtapaProductivaResource($etapaProductiva);
    }

    public function update(
        UpdateEtapaProductivaRequest $request,
        EtapaProductiva $etapaProductiva
    ): EtapaProductivaResource {
        Gate::authorize('update', $etapaProductiva);

        $etapaProductiva->update($request->validated());

        return new EtapaProductivaResource($etapaProductiva);
    }
}
