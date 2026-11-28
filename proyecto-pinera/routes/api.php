
<?php

use App\Http\Controllers\Api\AreaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FincaController;
use App\Http\Controllers\Api\LoteController;
use App\Http\Controllers\Api\SeccionController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:login');

Route::middleware(['auth:sanctum', 'throttle:api'])
    ->group(function (): void {

        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);

        Route::apiResource('fincas', FincaController::class);

        // Administracion de lotes - Fase 2
        Route::get('fincas/{finca}/lotes', [
            LoteController::class, 'indexPorFinca',
        ]);

        Route::post('fincas/{finca}/lotes', [
            LoteController::class, 'store',
        ]);

        Route::apiResource('lotes', LoteController::class)
            ->except(['store'])
            ->parameters(['lotes' => 'lote']);

        // Administracion de secciones - Fase 2
        Route::get('lotes/{lote}/secciones', [
            SeccionController::class, 'indexPorLote',
        ]);

        Route::apiResource('secciones', SeccionController::class)
            ->parameters(['secciones' => 'seccion']);

        // Gestion de areas - Fase 3
        Route::get('secciones/{seccion}/areas', [
            SeccionController::class, 'areas',
        ]);

        Route::patch('secciones/{seccion}/areas', [
            SeccionController::class, 'actualizarAreas',
        ]);

        Route::get('lotes/{lote}/areas', [
            AreaController::class, 'resumenPorLote',
        ]);

        Route::get('fincas/{finca}/areas', [
            AreaController::class, 'resumenPorFinca',
        ]);
    });
