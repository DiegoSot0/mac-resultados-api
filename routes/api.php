<?php

use App\Http\Controllers\Api\AnsController;
use App\Http\Controllers\Api\CumplimientoMacController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OcupabilidadController;
use App\Http\Controllers\Api\PuntualidadController;
use App\Http\Controllers\Api\InterrupcionesController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
Route::post('/ocupabilidad/resumen', [OcupabilidadController::class, 'resumen']);
Route::post('/ocupabilidad/resumen-mac', [OcupabilidadController::class, 'resumenPorMac']);
Route::post('ocupabilidad/centros-mac', [OcupabilidadController::class, 'listarCentrosMac']);
Route::get('ocupabilidad/entidades-por-centro', [OcupabilidadController::class, 'entidadesPorCentroMac']);
//-------------------------- POR CENTRO MAC --------------------------------------------------------
Route::get('/ocupabilidad/pivote-mensual/{anio}', [OcupabilidadController::class, 'pivoteMensual']);

Route::get('ocupabilidad/resumen-por-mac', [OcupabilidadController::class, 'resumenPorMac']);
//-------------------------- POR MODULO ---------------------------------------------------
Route::get('ocupabilidad/resumen-modulo', [OcupabilidadController::class, 'resumenAsistHabilesPorModulo']);

//--------------------------  POR ENTIDADES --------------------------------------------------------
Route::get('ocupabilidad/resumen-entidad', [OcupabilidadController::class, 'resumenAsistHabilesPorEntidad']);
Route::get('/ocupabilidad/resumen-por-entidad', [OcupabilidadController::class, 'resumenAsistHabilesPorMacEntidad']);

Route::get('ocupabilidad/indicador-mes', [OcupabilidadController::class, 'indicadorMesActual']);

//-------------------------- LISTAR -----------------------------------------------------------
Route::get('ocupabilidad/listar-macs', [OcupabilidadController::class, 'listarCentrosMacActivos']);
Route::get('ocupabilidad/listar-entidades', [OcupabilidadController::class, 'listarEntidadesActivas']);

Route::get('/ocupabilidad/resumen-mensual-mac-entidad', [OcupabilidadController::class, 'resumenMensualMacEntidad']);
Route::get('/ocupabilidad/resumen-modulo-entidad',[OcupabilidadController::class, 'resumenAsistHabilesModuloEntidad']
);
//---------------------- PUNTUALIDAD -------------------------------------------------
Route::get('/puntualidad/resumen', [PuntualidadController::class, 'resumen']);
Route::get('/puntualidad/resumen-modulo', [PuntualidadController::class, 'resumenPorModulo']);
Route::get('/puntualidad/por-macentidad', [PuntualidadController::class, 'resumenPorMacEntidad']);
Route::get('/puntualidad/por-entidad', [PuntualidadController::class, 'resumenPorEntidad']);
Route::get('/puntualidad/resumen-mensual-por-entidad', [PuntualidadController::class, 'resumenMensualPorEntidad']);
Route::get('/puntualidad/resumen-mensual', [PuntualidadController::class, 'resumenMensual']);
Route::get('/puntualidad/cierre-mensual', [PuntualidadController::class, 'cierreMensual']);
//----------------------- OCUPABILIDAD -------------------------------
Route::get('/ocupabilidad/resumen-mensual', [OcupabilidadController::class, 'resumenMensual']);

//----------------------- ANS -----------------------------------------------------------
Route::get('/ans/general', [AnsController::class, 'general']);
Route::get('/ans/macs', [AnsController::class, 'listarMac']);
Route::get('/ans/entidad', [AnsController::class, 'cumplimientoEntidad']);
Route::prefix('ans')->group(function () {
    Route::get('/entidades', [AnsController::class, 'listarEntidades']);
    Route::get('/servicios', [AnsController::class, 'listarServicios']);
    Route::get('/cumplimiento-mac-servicio', [AnsController::class, 'cumplimientoMacServicio']);
});

Route::get('/cumplimiento/mac', [CumplimientoMacController::class, 'resumen']);
Route::get('/cumplimiento/mac-entidad', [CumplimientoMacController::class, 'resumenPorEntidad']);
Route::get('/cumplimiento/centros', [CumplimientoMacController::class, 'centros']);
Route::get('/cumplimiento/entidades', [CumplimientoMacController::class, 'entidades']);
Route::get('/cumplimiento/entidad-mac', [CumplimientoMacController::class, 'resumenEntidadPorMac']);
Route::get('/cumplimiento/entidad-total', [CumplimientoMacController::class, 'resumenEntidadTotal']);

Route::prefix('interrupciones')->group(function () {
    Route::get('/resumen-mac', [InterrupcionesController::class, 'resumenMac']);
    Route::get('/resumen-entidad', [InterrupcionesController::class, 'resumenMacEntidad']);
    Route::get('/entidad-mac', [InterrupcionesController::class, 'entidadMac']);
    Route::get('/tipificacion-mac', [InterrupcionesController::class, 'tipificacionMac']);
    Route::get('/listar-tipificaciones', [InterrupcionesController::class, 'listarTipificaciones']);
});