<?php

namespace App\Http\Controllers\API;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class OcupabilidadController extends Controller
{

    public function resumenPorMac(Request $request)
    {
        // Validación de parámetros
        $request->validate([
            'fecha_inicio'     => 'required|date',
            'fecha_fin'        => 'required|date|after_or_equal:fecha_inicio',
            'centro_mac'       => 'nullable|integer|min:0',
            'administrada_pcm' => 'required|in:SI,NO,TODOS', // Obligatorio
        ]);

        $fechaInicio     = $request->input('fecha_inicio');
        $fechaFin        = $request->input('fecha_fin');
        $centroMac       = $request->input('centro_mac', 0);
        $administradaPcm = $request->input('administrada_pcm');

        try {
            // Llamar al procedimiento con 4 parámetros
            $raw = DB::select(
                'CALL db_centro_mac_reporte.SP_RESUMEN_ASIST_HABILES_POR_MAC(?, ?, ?, ?)',
                [$centroMac, $fechaInicio, $fechaFin, $administradaPcm]
            );

            // Ordenar por mayor promedio de asistencia / días hábiles
            $datosOrdenados = collect($raw)
                ->sortByDesc('PROM_ASIST_HAB')
                ->values()
                ->all();

            return response()->json([
                'data' => $datosOrdenados
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al ejecutar el procedimiento almacenado: ' . $e->getMessage()
            ], 500);
        }
    }
    public function listarCentrosMacActivos()
    {
        $macs = DB::select('CALL db_centro_mac_reporte.SP_LISTAR_MAC_O_ENTIDAD(?)', [1]);

        return response()->json([
            'data' => $macs
        ]);
    }

    public function listarEntidadesActivas()
    {
        $entidades = DB::select('CALL db_centro_mac_reporte.SP_LISTAR_MAC_O_ENTIDAD(?)', [2]);

        return response()->json([
            'data' => $entidades
        ]);
    }
    public function resumenAsistHabilesPorModulo(Request $request)
    {
        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
            'centro_mac'   => 'sometimes|integer|min:0'
        ]);

        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin    = $request->input('fecha_fin');
        $centroMac   = $request->input('centro_mac', 0); // Por defecto 0 = todos

        try {
            $resultados = DB::select(
                'CALL db_centro_mac_reporte.SP_RESUMEN_ASIST_HABILES_MODULO(?, ?, ?)',
                [$centroMac, $fechaInicio, $fechaFin]
            );

            // Ordenar por nombre de módulo (N_MODULO)
            $ordenados = collect($resultados)
                ->sortBy([
                    ['NOMBRE_MAC', 'asc'],
                    ['N_MODULO', 'asc'],

                ])
                ->values();

            return response()->json([
                'data' => $ordenados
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
            'idmac' => 'required|integer',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
        ]);

        $idmac = $request->query('idmac');
        $fechaInicio = $request->query('fecha_inicio');
        $fechaFin = $request->query('fecha_fin');

        $resultados = DB::select('CALL db_centro_mac_reporte.SP_RESUMEN_ASIST_HABILES_POR_MAC_ENTIDAD(?, ?, ?)', [
            $idmac,
            $fechaInicio,
            $fechaFin
        ]);

        $ordenados = collect($resultados)
            ->sortBy([
                ['PROM_ASIST_HAB', 'desc'],
                ['NOMBRE_ENTIDAD', 'asc']
            ])
            ->values();

        return response()->json($ordenados);
    }
    public function resumenAsistHabilesPorMacEntidad(Request $request)
    {
        $request->validate([
            'centro_mac'   => 'required|integer|min:0',
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
        ]);

        $idMac       = $request->query('centro_mac');
        $fechaInicio = $request->query('fecha_inicio');
        $fechaFin    = $request->query('fecha_fin');

        try {
            $resultados = DB::select(
                'CALL db_centro_mac_reporte.SP_RESUMEN_ASIST_HABILES_POR_MAC_ENTIDAD(?, ?, ?)',
                [$idMac, $fechaInicio, $fechaFin]
            );

            $ordenados = collect($resultados)
                ->sortBy([
                    ['NOMBRE_MAC', 'asc'],
                    ['NOMBRE_ENTIDAD', 'asc']
                ])
                ->values();

            return response()->json([
                'data' => $ordenados
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al ejecutar el procedimiento: ' . $e->getMessage()
            ], 500);
        }
    }

    public function entidadesPorCentroMac(Request $request)
    {
        $idCentroMac = $request->input('idcentro_mac');

        $entidades = DB::table('m_modulo')
            ->join('m_entidad', 'm_entidad.identidad', '=', 'm_modulo.identidad')
            ->where('m_modulo.idcentro_mac', $idCentroMac)
            ->select('m_entidad.identidad as id', 'm_entidad.nombre_entidad as nombre')
            ->distinct()
            ->orderBy('m_entidad.nombre_entidad')
            ->get();

        return response()->json(['data' => $entidades]);
    }
    public function resumenAsistHabilesPorEntidad(Request $request)
    {
        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
            'identidad'    => 'nullable|integer|min:0',
            'administrada_pcm'    => 'nullable|string|in:SI,NO,TODOS'
        ]);

        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin    = $request->input('fecha_fin');
        $identidad   = $request->input('identidad', 0);      // Por defecto: todas
        $adminPCM    = $request->input('administrada_pcm', 'TODOS'); // Por defecto: TODOS

        try {
            $resultados = DB::select(
                'CALL db_centro_mac_reporte.SP_RESUMEN_ASIST_HABILES_ENTIDAD(?, ?, ?, ?)',
                [$identidad, $fechaInicio, $fechaFin, $adminPCM]
            );

            // Ordenar por mayor a menor porcentaje de asistencia-hábil
            $ordenados = collect($resultados)
                ->sortByDesc('PROM_ASIST_HAB')
                ->values();

            return response()->json([
                'data' => $ordenados
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al ejecutar el procedimiento: ' . $e->getMessage()
            ], 500);
        }
    }

    public function indicadorMesActual(Request $request)
    {
        // Parámetros de entrada (con valor por defecto)
        $idEntidad       = $request->input('identidad', 0);
        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin    = $request->input('fecha_fin');

        // Validación básica (puedes refinar con FormRequest)
        if (! $fechaInicio || ! $fechaFin) {
            return response()->json([
                'error'   => 'Debes enviar fecha_inicio y fecha_fin',
            ], 422);
        }

        // Llamada al stored procedure
        $datos = DB::select(
            'CALL db_centro_mac_reporte.SP_RESUMEN_HABILES_ASISTENCIA_MAC(?, ?, ?)',
            [$idEntidad, $fechaInicio, $fechaFin]
        );

        // Devolver como { data: [...] }
        return response()->json([
            'data' => $datos
        ]);
    }
    public function pivoteMensual($anio)
    {
        try {
            $result = DB::select("CALL SP_OCUPABILIDAD_PIVOTE_MENSUAL_ANIO(?)", [$anio]);

            return response()->json([
                'success' => true,
                'anio' => (int) $anio,
                'data' => $result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener datos de ocupabilidad pivote mensual',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function resumenMensual(Request $request)
    {
        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date',
            'idmac'        => 'nullable|integer'
        ]);

        $fechaInicio = $request->query('fecha_inicio');
        $fechaFin    = $request->query('fecha_fin');
        $idmac       = $request->query('idmac', 0); // por defecto: todos los MAC

        $resultados = DB::select('CALL SP_RESUMEN_ASIST_HABILES_POR_MENSUAL_MAC(?, ?, ?)', [
            $fechaInicio,
            $fechaFin,
            $idmac
        ]);

        return response()->json([
            'success' => true,
            'data' => $resultados
        ]);
    }
    public function resumenMensualMacEntidad(Request $request)
    {
        $request->validate([
            'centro_mac'   => 'required|integer',
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date'
        ]);

        $centroMac   = $request->centro_mac;
        $fechaInicio = $request->fecha_inicio;
        $fechaFin    = $request->fecha_fin;

        try {

            $data = DB::select(
                "CALL SP_RESUMEN_MENSUAL_MAC_ENTIDAD_PORCENTAJE(?, ?, ?)",
                [$centroMac, $fechaInicio, $fechaFin]
            );

            // 🔥 Limpieza numérica para Angular
            $data = collect($data)->map(function ($item) {
                return [
                    'IDENTIDAD'             => (int) $item->IDENTIDAD,
                    'NOMBRE_ENTIDAD'        => $item->NOMBRE_ENTIDAD,
                    'ABREV_ENTIDAD'         => $item->ABREV_ENTIDAD,
                    'ANIO'                  => (int) $item->ANIO,
                    'MES'                   => (int) $item->MES,
                    'DIAS_HABILES'          => (int) $item->DIAS_HABILES,
                    'ASISTENCIAS'           => (int) $item->ASISTENCIAS,
                    'PUNTUALES_816'         => (int) $item->PUNTUALES_816,
                    'PORC_OCUPABILIDAD'     => (float) $item->PORC_OCUPABILIDAD,
                    'PORC_PUNTUALIDAD_816'  => (float) $item->PORC_PUNTUALIDAD_816,
                ];
            });

            return response()->json([
                'success' => true,
                'data'    => $data
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'Error al ejecutar procedimiento',
                'error'   => $e->getMessage()
            ], 500);
        }
    }
    public function resumenAsistHabilesModuloEntidad(Request $request)
    {
        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
            'identidad'    => 'sometimes|integer|min:0'
        ]);

        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin    = $request->input('fecha_fin');
        $identidad   = $request->input('identidad', 0); // 0 = todas las entidades

        try {

            $resultados = DB::select(
                'CALL db_centro_mac_reporte.SP_RESUMEN_ASIST_HABILES_MODULO_ENTIDAD(?, ?, ?)',
                [$identidad, $fechaInicio, $fechaFin]
            );

            $ordenados = collect($resultados)
                ->sortBy([
                    ['NOMBRE_ENTIDAD', 'asc'],
                    ['NOMBRE_MAC', 'asc'],
                    ['N_MODULO', 'asc']
                ])
                ->values();

            return response()->json([
                'data' => $ordenados
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'error' => 'Error al ejecutar el procedimiento: ' . $e->getMessage()
            ], 500);
        }
    }
}
