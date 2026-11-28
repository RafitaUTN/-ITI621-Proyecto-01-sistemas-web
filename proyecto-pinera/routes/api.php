<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FincaController;
use App\Http\Controllers\Api\LoteController;
use App\Http\Controllers\Api\SeccionController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::apiResource('fincas', FincaController::class);

    // Administración de lotes - Fase 2
    Route::get('fincas/{finca}/lotes', [LoteController::class, 'indexPorFinca']);

    Route::post('fincas/{finca}/lotes', [LoteController::class, 'store']);

    Route::apiResource('lotes', LoteController::class)
        ->except(['store'])
        ->parameters(['lotes' => 'lote']);

    // Administración de secciones - Fase 2
    Route::get('lotes/{lote}/secciones', [
        SeccionController::class,
        'indexPorLote',
    ]);

    Route::apiResource('secciones', SeccionController::class)
        ->parameters(['secciones' => 'seccion']);


        Route::get(
    'secciones/{seccion}/areas',
    [SeccionController::class, 'areas']
);

Route::patch(
    'secciones/{seccion}/areas',
    [SeccionController::class, 'actualizarAreas']
);


});
