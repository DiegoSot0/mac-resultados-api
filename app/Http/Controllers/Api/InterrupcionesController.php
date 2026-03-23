<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class InterrupcionesController extends Controller
{

    /* 1. RESUMEN POR MAC */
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


    /* 2. RESUMEN POR MAC Y ENTIDAD */
    public function resumenMacEntidad(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mac' => 'nullable|integer|min:0',
            'identidad' => 'nullable|integer|min:0',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $mac = $request->mac ?? 0;
            $identidad = $request->identidad ?? 0;

            $fi = Carbon::parse($request->fecha_inicio)->format('Y-m-d');
            $ff = Carbon::parse($request->fecha_fin)->format('Y-m-d');

            $data = DB::select(
                "CALL db_centros_mac.SP_RESUMEN_INTERRUPCIONES_MAC_ENTIDAD(?,?,?,?)",
                [$mac, $identidad, $fi, $ff]
            );

            return response()->json([
                'ok' => true,
                'filtros' => [
                    'mac' => $mac,
                    'identidad' => $identidad,
                    'fecha_inicio' => $fi,
                    'fecha_fin' => $ff
                ],
                'total_registros' => count($data),
                'data' => $data
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Error interno del servidor',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /* 3. ENTIDAD → SEPARADO POR MAC */
    public function entidadMac(Request $request)
    {
        try {

            // VALIDACIÓN
            $request->validate([
                'identidad'    => 'required|integer',
                'fecha_inicio' => 'required|date',
                'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio'
            ]);

            $identidad = (int) $request->identidad;
            $fi = $request->fecha_inicio;
            $ff = $request->fecha_fin;

            // EJECUCIÓN SP
            $data = DB::select(
                "CALL db_centros_mac.SP_INTERRUPCIONES_ENTIDAD_MAC(?,?,?)",
                [$identidad, $fi, $ff]
            );

            // NORMALIZAR RESPUESTA
            $data = collect($data)->map(function ($row) {
                return [
                    'idcentro_mac'        => $row->idcentro_mac,
                    'nombre_mac'          => $row->nombre_mac,
                    'identidad'           => $row->identidad,
                    'nombre_entidad'      => $row->nombre_entidad,

                    'total_interrupciones' => (int) $row->total_interrupciones,
                    'abiertas'            => (int) $row->abiertas,
                    'mayores_3h'          => (int) $row->mayores_3h,
                    'menores_3h'          => (int) $row->menores_3h,
                ];
            });

            // RESPONSE
            return response()->json([
                'success' => true,
                'data'    => $data,
                'total'   => $data->count()
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {

            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors'  => $e->errors()
            ], 422);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'Error interno del servidor',
                'error'   => $e->getMessage()
            ], 500);
        }
    }


    /* 4. TIPIFICACION POR MAC */
    public function tipificacionMac(Request $request)
    {
        $request->validate([
            'mac' => 'nullable|integer|min:0',
            'tipificacion' => 'nullable|integer|min:0',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
        ]);

        try {
            $mac = $request->mac ?? 0;
            $tipificacion = $request->tipificacion ?? 0;

            $fi = Carbon::parse($request->fecha_inicio)->format('Y-m-d');
            $ff = Carbon::parse($request->fecha_fin)->format('Y-m-d');

            $data = DB::select(
                "CALL db_centros_mac.SP_INTERRUPCIONES_TIPIFICACION_MAC(?,?,?,?)",
                [$mac, $tipificacion, $fi, $ff]
            );

            return response()->json([
                'ok' => true,
                'filtros' => [
                    'mac' => $mac,
                    'tipificacion' => $tipificacion,
                    'fecha_inicio' => $fi,
                    'fecha_fin' => $ff
                ],
                'total' => count($data),
                'data' => $data
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Error interno del servidor',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function listarTipificaciones()
    {
        $data = DB::table('db_centros_mac.m_tipo_int_obs')
            ->where('status', 1)
            ->where('tipo_obs', 'INTERRUPCIÓN')
            ->select(
                'id_tipo_int_obs',
                'tipo',
                'nom_tipo_int_obs'
            )
            ->orderBy('tipo')
            ->orderBy('numeracion')
            ->get();

        return response()->json([
            'data' => $data
        ]);
    }
}
