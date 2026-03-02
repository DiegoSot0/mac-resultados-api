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
        $tipo        = $request->input('tipo', 'TODOS');

        try {
            $data = DB::select("CALL db_centro_mac_tiempos.SP_RESUMEN_CUMPLIMIENTO_MAC(?, ?, ?, ?)", [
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

        if (!$fechaInicio || !$fechaFin || !$nomMac) {
            return response()->json([
                'ok' => false,
                'msg' => 'Los campos fecha_inicio, fecha_fin y nom_mac son obligatorios.'
            ], 422);
        }

        try {
            $data = DB::select("CALL db_centro_mac_tiempos.SP_RESUMEN_CUMPLIMIENTO_MAC_ENTIDAD(?, ?, ?, ?)", [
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
        $entidad     = $request->input('entidad');
        $tipo        = $request->input('tipo', 'TODOS');

        if (!$fechaInicio || !$fechaFin || !$entidad) {
            return response()->json([
                'ok' => false,
                'msg' => 'Los campos fecha_inicio, fecha_fin y entidad son obligatorios.'
            ], 422);
        }

        try {
            $data = DB::select("CALL db_centro_mac_tiempos.SP_RESUMEN_CUMPLIMIENTO_ENTIDAD_POR_MAC(?, ?, ?, ?)", [
                $fechaInicio,
                $fechaFin,
                $entidad,
                $tipo
            ]);

            return response()->json([
                'ok' => true,
                'data' => $data
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'ok' => false,
                'msg' => 'Error al ejecutar SP_RESUMEN_CUMPLIMIENTO_ENTIDAD_POR_MAC',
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

    /** 🔹 Listar Entidades distintas */
    public function entidades()
    {
        $data = DB::table('db_centro_mac_tiempos.import_cumplimiento_ans')
            ->selectRaw('DISTINCT entidad_principal AS nombre_entidad')
            ->whereNotNull('entidad_principal')
            ->orderBy('entidad_principal')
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
