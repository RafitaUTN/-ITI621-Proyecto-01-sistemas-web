<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFincaRequest;
use App\Http\Requests\UpdateFincaRequest;
use App\Http\Resources\FincaResource;
use App\Models\Finca;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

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

    public function update(UpdateFincaRequest $request, Finca $finca): FincaResource
    {
        Gate::authorize('update', $finca);
        $finca->update($request->validated());

        return new FincaResource($finca);
    }

    public function destroy(Finca $finca): Response
    {
        Gate::authorize('delete', $finca);
        $finca->delete();

        return response()->noContent();
    }
}
