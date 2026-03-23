<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InterrupcionesController extends Controller
{

    /* ============================================
       1. RESUMEN POR MAC
    ============================================ */
    public function resumenMac(Request $request)
    {
        $mac = $request->mac ?? 0;
        $fi = $request->fecha_inicio;
        $ff = $request->fecha_fin;

        $data = DB::select(
            "CALL db_centros_mac.SP_RESUMEN_INTERRUPCIONES_MAC(?,?,?)",
            [$mac, $fi, $ff]
        );

        return response()->json([
            'data' => $data
        ]);
    }


    /* ============================================
       2. RESUMEN POR MAC Y ENTIDAD
    ============================================ */
    public function resumenMacEntidad(Request $request)
    {
        $mac = $request->mac ?? 0;
        $identidad = $request->identidad ?? 0;
        $fi = $request->fecha_inicio;
        $ff = $request->fecha_fin;

        $data = DB::select(
            "CALL db_centros_mac.SP_RESUMEN_INTERRUPCIONES_MAC_ENTIDAD(?,?,?,?)",
            [$mac, $identidad, $fi, $ff]
        );

        return response()->json([
            'data' => $data
        ]);
    }


    /* ============================================
       3. ENTIDAD → SEPARADO POR MAC
    ============================================ */
    public function entidadMac(Request $request)
    {
        $identidad = $request->identidad;
        $fi = $request->fecha_inicio;
        $ff = $request->fecha_fin;

        $data = DB::select(
            "CALL db_centros_mac.SP_INTERRUPCIONES_ENTIDAD_MAC(?,?,?)",
            [$identidad, $fi, $ff]
        );

        return response()->json([
            'data' => $data
        ]);
    }


    /* ============================================
       4. TIPIFICACION POR MAC
    ============================================ */
    public function tipificacionMac(Request $request)
    {
        $mac = $request->mac ?? 0;
        $tipificacion = $request->tipificacion ?? 0;
        $fi = $request->fecha_inicio;
        $ff = $request->fecha_fin;

        $data = DB::select(
            "CALL db_centros_mac.SP_INTERRUPCIONES_TIPIFICACION_MAC(?,?,?,?)",
            [$mac, $tipificacion, $fi, $ff]
        );

        return response()->json([
            'data' => $data
        ]);
    }
}