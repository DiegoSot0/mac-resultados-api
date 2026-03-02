<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PuntualidadController extends Controller
{
    public function resumen(Request $request)
    {
        $request->validate([
            'fecha_inicio'     => 'required|date',
            'fecha_fin'        => 'required|date|after_or_equal:fecha_inicio',
            'centro_mac'       => 'nullable|integer|min:0',
            'administrada_pcm' => 'required|in:SI,NO,TODOS', // requerido y limitado a 3 valores
        ]);

        $fechaInicio   = $request->query('fecha_inicio');
        $fechaFin      = $request->query('fecha_fin');
        $idMac         = $request->query('centro_mac', 0);
        $administrada  = $request->query('administrada_pcm'); // siempre uno de los tres

        try {
            $resultados = DB::select(
                'CALL db_centro_mac_reporte.SP_RESUMEN_OCUPABILIDAD_PUNTUALIDAD(?, ?, ?, ?)',
                [$idMac, $fechaInicio, $fechaFin, $administrada]
            );

            $ordenado = collect($resultados)
                ->sortByDesc('PCT_PUNTUALIDAD_816')
                ->values();

            return response()->json([
                'data' => $ordenado
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al ejecutar el procedimiento almacenado: ' . $e->getMessage()
            ], 500);
        }
    }


    public function resumenPorModulo(Request $request)
    {
        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
            'centro_mac'   => 'nullable|integer|min:0',
        ]);

        $fechaInicio = $request->query('fecha_inicio');
        $fechaFin    = $request->query('fecha_fin');
        $idMac       = $request->query('centro_mac', 0); // 0 = todos

        try {
            $resultados = DB::select(
                'CALL db_centro_mac_reporte.SP_RESUMEN_OCUPABILIDAD_PUNTUALIDAD_MODULO(?, ?, ?)',
                [$idMac, $fechaInicio, $fechaFin]
            );

            return response()->json([
                'data' => $resultados
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al ejecutar el procedimiento: ' . $e->getMessage()
            ], 500);
        }
    }
    public function resumenPorMacEntidad(Request $request)
    {
        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
            'centro_mac'   => 'nullable|integer|min:0',
        ]);

        $fechaInicio = $request->query('fecha_inicio');
        $fechaFin    = $request->query('fecha_fin');
        $idMac       = $request->query('centro_mac', 0); // Por defecto: todos los MAC

        try {
            $resultados = DB::select(
                'CALL db_centro_mac_reporte.SP_RESUMEN_OCUPABILIDAD_PUNTUALIDAD_POR_MAC_ENTIDAD(?, ?, ?)',
                [$idMac, $fechaInicio, $fechaFin]
            );

            return response()->json([
                'data' => $resultados
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al ejecutar el procedimiento: ' . $e->getMessage()
            ], 500);
        }
    }
    public function resumenPorEntidad(Request $request)
    {
        $request->validate([
            'fecha_inicio'      => 'required|date',
            'fecha_fin'         => 'required|date|after_or_equal:fecha_inicio',
            'entidad'           => 'nullable|integer|min:0',
            'administrada_pcm'  => 'nullable|string|in:SI,NO,TODOS',
        ]);

        $fechaInicio = $request->query('fecha_inicio');
        $fechaFin    = $request->query('fecha_fin');
        $idEntidad   = $request->query('entidad', 0);          // 0 = todas
        $adminPCM    = $request->query('administrada_pcm', 'TODOS');

        try {
            $rows = collect(DB::select(
                'CALL db_centro_mac_reporte.SP_RESUMEN_OCUPABILIDAD_PUNTUALIDAD_POR_ENTIDAD(?, ?, ?, ?)',
                [$idEntidad, $fechaInicio, $fechaFin, $adminPCM]
            ));

            // Si el SP ya trae NOMBRE_PADRE, esto no hace nada.
            // Si no lo trae, lo resolvemos con una sola consulta a m_entidad.
            $parentIds = $rows->pluck('ID_PADRE')->filter()->unique()->values();

            $padres = $parentIds->isEmpty()
                ? collect()
                : DB::table('db_centros_mac.m_entidad')
                ->whereIn('IDENTIDAD', $parentIds)
                ->pluck('NOMBRE_ENTIDAD', 'IDENTIDAD'); // [IDENTIDAD_PADRE => NOMBRE_ENTIDAD_PADRE]

            $data = $rows->map(function ($r) use ($padres) {
                // Prioriza lo que venga del SP; si está vacío, completa con el lookup
                $nombrePadre = $r->NOMBRE_PADRE ?? null;
                if (!$nombrePadre && !empty($r->ID_PADRE)) {
                    $nombrePadre = $padres[$r->ID_PADRE] ?? null;
                }
                // Adjunta el campo sin alterar el resto
                $r->NOMBRE_PADRE = $nombrePadre;
                return $r;
            })->values();

            return response()->json(['data' => $data]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al ejecutar el procedimiento: ' . $e->getMessage()
            ], 500);
        }
    }


    public function resumenMensualPorEntidad(Request $request)
    {
        $request->validate([
            'identidad'     => 'required|integer',
            'fecha_inicio'  => 'required|date',
            'fecha_fin'     => 'required|date|after_or_equal:fecha_inicio',
            'administrada_pcm'     => 'nullable|string|in:SI,NO,TODOS'
        ]);

        try {
            $identidad   = $request->input('identidad');
            $fechaInicio = $request->input('fecha_inicio');
            $fechaFin    = $request->input('fecha_fin');
            $adminPCM    = $request->input('administrada_pcm', 'TODOS');

            $resultados = collect(DB::select(
                'CALL db_centro_mac_reporte.SP_RESUMEN_OCUPABILIDAD_PUNTUALIDAD_MENSUAL_POR_ENTIDAD(?, ?, ?, ?)',
                [$identidad, $fechaInicio, $fechaFin, $adminPCM]
            ));

            // Agrupar por IDMAC + IDENTIDAD
            $agrupado = $resultados
                ->groupBy(fn($row) => $row->IDCENTRO_MAC . '_' . $row->IDENTIDAD)
                ->map(function ($grupo) {
                    $primero = $grupo->first();
                    $fila = [
                        'IDMAC'             => $primero->IDCENTRO_MAC,
                        'Centro_MAC'        => $primero->NOMBRE_MAC,
                        'Entidad'           => $primero->NOMBRE_ENTIDAD,
                        'administrada_pcm'  => $primero->administrada_pcm,
                    ];

                    foreach ($grupo as $mesData) {
                        $mes = (int) $mesData->MES;

                        $fila["{$mes}-DiasHabiles"]   = $mesData->DIAS_HABILES;
                        $fila["{$mes}-Asistencias"]   = $mesData->ASISTENCIAS;
                        $fila["{$mes}-Puntuales"]     = $mesData->PUNTUALES_816;
                        $fila["{$mes}-Ocupabilidad"]  = round($mesData->OCUPABILIDAD * 100, 1);
                        $fila["{$mes}-Puntualidad"]   = round($mesData->PCT_PUNTUALIDAD_816 * 100, 1);
                    }

                    return $fila;
                })
                ->values();

            return response()->json([
                'success' => true,
                'data' => $agrupado
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al ejecutar el procedimiento almacenado',
                'error'   => $e->getMessage()
            ], 500);
        }
    }
    public function resumenMensual(Request $request)
    {
        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
            'centro_mac'   => 'nullable|integer|min:0',
        ]);

        $fechaInicio = $request->query('fecha_inicio');
        $fechaFin    = $request->query('fecha_fin');
        $idMac       = $request->query('centro_mac', 0); // 0 = todos los MAC

        try {
            $resultados = DB::select(
                'CALL db_centro_mac_reporte.SP_RESUMEN_OCUPABILIDAD_PUNTUALIDAD_MENSUAL(?, ?, ?)',
                [$idMac, $fechaInicio, $fechaFin]
            );

            return response()->json([
                'success' => true,
                'data' => $resultados
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al ejecutar el procedimiento',
                'error'   => $e->getMessage()
            ], 500);
        }
    }
    public function cierreMensual(Request $request)
    {
        $request->validate([
            'anio' => 'required|integer|min:2020',
            'mes'  => 'required|integer|min:1|max:12',
        ]);

        $anio = $request->query('anio');
        $mes  = $request->query('mes');

        try {
            $resultados = DB::select(
                'CALL db_centro_mac_reporte.SP_CIERRE_ASISTENCIA_MENSUAL_MAC(?, ?)',
                [$anio, $mes]
            );

            return response()->json([
                'success' => true,
                'anio'    => $anio,
                'mes'     => $mes,
                'data'    => $resultados
            ], 200);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'Error al ejecutar el procedimiento de cierre mensual',
                'error'   => $e->getMessage()
            ], 500);
        }
    }
}
