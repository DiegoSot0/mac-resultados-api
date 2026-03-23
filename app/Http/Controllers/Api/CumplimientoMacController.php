<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CumplimientoMacController extends Controller
{
    public function resumen(Request $request)
    {
        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin    = $request->input('fecha_fin');
        $nomMac      = $request->input('nom_mac', 'TODOS');
        $tipo        = $request->input('tipo') ?: null;

        try {

            $data = DB::select(
                "CALL db_centro_mac_tiempos.SP_RESUMEN_CUMPLIMIENTO_MAC(?, ?, ?, ?)",
                [
                    $fechaInicio,
                    $fechaFin,
                    $nomMac,
                    $tipo
                ]
            );

            return response()->json([
                'ok' => true,
                'data' => $data
            ], 200);
        } catch (\Exception $e) {

            return response()->json([
                'ok' => false,
                'msg' => 'Error al ejecutar el procedimiento almacenado',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * 🔹 Resumen por entidad dentro del MAC (usa SP_RESUMEN_CUMPLIMIENTO_MAC_ENTIDAD)
     */
    public function resumenPorEntidad(Request $request)
    {
        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin    = $request->input('fecha_fin');
        $nomMac      = $request->input('nom_mac');
        $tipo        = $request->input('tipo', 'TODOS');

        if (!$fechaInicio || !$fechaFin) {
            return response()->json([
                'ok' => false,
                'msg' => 'Las fechas fecha_inicio y fecha_fin son obligatorias.'
            ], 422);
        }

        if (!$nomMac) {
            return response()->json([
                'ok' => false,
                'msg' => 'El campo nom_mac es obligatorio.'
            ], 422);
        }

        try {

            $data = DB::select("
            CALL db_centro_mac_tiempos.SP_RESUMEN_CUMPLIMIENTO_MAC_ENTIDAD(?,?,?,?)
        ", [
                $fechaInicio,
                $fechaFin,
                $nomMac,
                $tipo
            ]);

            return response()->json([
                'ok' => true,
                'data' => $data
            ], 200);
        } catch (\Exception $e) {

            return response()->json([
                'ok' => false,
                'msg' => 'Error al ejecutar SP_RESUMEN_CUMPLIMIENTO_MAC_ENTIDAD',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    /**
     * 🔹 Resumen de una ENTIDAD en todos los MAC
     */
    public function resumenEntidadPorMac(Request $request)
    {
        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin    = $request->input('fecha_fin');
        $entidad     = $request->input('entidad', 'TODOS');
        $tipo        = $request->input('tipo', 'TODOS');

        if (!$fechaInicio || !$fechaFin) {
            return response()->json([
                'ok' => false,
                'msg' => 'Los campos fecha_inicio y fecha_fin son obligatorios.'
            ], 422);
        }

        try {

            $data = DB::select(
                "CALL db_centro_mac_tiempos.SP_RESUMEN_ENTIDAD(?,?,?,?)",
                [
                    $fechaInicio,
                    $fechaFin,
                    $entidad,
                    $tipo
                ]
            );

            return response()->json([
                'ok' => true,
                'data' => $data
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'ok' => false,
                'msg' => 'Error al ejecutar SP_RESUMEN_ENTIDAD',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    /** 🔹 Listar Centros MAC distintos */
    public function centros()
    {
        $data = DB::table('db_centro_mac_tiempos.import_cumplimiento_ans')
            ->selectRaw('DISTINCT nom_mac AS nombre_mac')
            ->whereNotNull('nom_mac')
            ->orderBy('nom_mac')
            ->get();

        return response()->json([
            'ok' => true,
            'data' => $data
        ]);
    }

    /** 🔹 Listar Entidades del catálogo */
    public function entidades()
    {
        $data = DB::table('db_centro_mac_tiempos.catalogo_entidades')
            ->select(
                'id_entidad as id',
                'nome as nombre'
            )
            ->where('status', 1)
            ->orderBy('nome')
            ->get();

        return response()->json([
            'ok' => true,
            'data' => $data
        ]);
    }
    /** 🔹 4. Resumen TOTAL por entidad (todos los MAC) */
    public function resumenEntidadTotal(Request $request)
    {
        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin    = $request->input('fecha_fin');
        $entidad     = $request->input('entidad', 'TODOS'); // 👈 ahora usamos "entidad"

        if (!$fechaInicio || !$fechaFin) {
            return response()->json([
                'ok' => false,
                'msg' => 'Los campos fecha_inicio y fecha_fin son obligatorios.'
            ], 422);
        }

        try {
            $data = DB::select("CALL db_centro_mac_tiempos.SP_RESUMEN_ENTIDAD_TOTAL(?, ?, ?)", [
                $fechaInicio,
                $fechaFin,
                $entidad
            ]);

            return response()->json([
                'ok' => true,
                'data' => $data
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'ok' => false,
                'msg' => 'Error al ejecutar SP_RESUMEN_ENTIDAD_TOTAL',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
