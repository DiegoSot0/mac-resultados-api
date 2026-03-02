<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnsController extends Controller
{
    public function listarMac()
    {
        try {
            // 🔹 Llamada al SP desde la conexión correcta (mysql_tiempos si aplica)
            $resultado = DB::connection('mysql_tiempos')
                ->select('CALL SP_LISTAR_MAC()');

            return response()->json([
                'success' => true,
                'message' => 'Listado de MAC obtenido correctamente',
                'data' => $resultado
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener los MAC: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Consulta General de ANS (Atención o Espera)
     */
    public function general(Request $request)
    {
        try {
            // 🔹 Parámetros mínimos requeridos
            $nom_mac      = $request->input('nom_mac', 'Todos');
            $fecha_inicio = $request->input('fecha_inicio', now()->toDateString());
            $fecha_fin    = $request->input('fecha_fin', now()->toDateString());

            // 🔹 Parámetros fijos por defecto
            $tipo_tiempo = 'espera';
            $entidad     = 'Todos';
            $servicio    = 'Todos';

            // 🔹 Llamada al SP (conexión mysql_tiempos)
            $resultado = DB::connection('mysql_tiempos')
                ->select('CALL SP_CONSULTAR_CUMPLIMIENTO_ANS(?, ?, ?, ?, ?, ?)', [
                    $tipo_tiempo,
                    $nom_mac,
                    $entidad,
                    $servicio,
                    $fecha_inicio,
                    $fecha_fin
                ]);

            // 🔹 Agrupar manualmente por MAC
            $agrupado = collect($resultado)
                ->groupBy('nom_mac')
                ->map(function ($items, $mac) {
                    return [
                        'mac' => $mac,
                        'total_registros' => $items->sum('total_registros'),
                        'cumple' => $items->sum('cumple'),
                        'no_cumple' => $items->sum('no_cumple'),
                        'porcentaje_cumplimiento' => round(
                            ($items->sum('cumple') / max($items->sum('total_registros'), 1)) * 100,
                            2
                        ),
                    ];
                })
                ->values(); // reinicia índices

            return response()->json([
                'success' => true,
                'message' => 'Resumen agrupado por MAC generado correctamente',
                'data' => $agrupado
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al ejecutar el procedimiento: ' . $e->getMessage(),
            ], 500);
        }
    }
    public function cumplimientoEntidad(Request $request)
    {
        try {
            // 🔹 Parámetros mínimos (los otros con default)
            $tipo_tiempo   = $request->input('tipo_tiempo', 'espera');
            $fecha_inicio  = $request->input('fecha_inicio', now()->toDateString());
            $fecha_fin     = $request->input('fecha_fin', now()->toDateString());

            // 🔹 Ejecutar el procedimiento almacenado
            $resultado = DB::connection('mysql_tiempos')
                ->select('CALL SP_CONSULTAR_CUMPLIMIENTO_ENTIDAD_FAST(?, ?, ?)', [
                    $tipo_tiempo,
                    $fecha_inicio,
                    $fecha_fin
                ]);

            // 🔹 Agrupar y calcular totales globales (opcional)
            $total = collect($resultado)->reduce(function ($carry, $item) {
                $carry['total_registros'] += $item->total_registros;
                $carry['cumple'] += $item->cumple;
                $carry['no_cumple'] += $item->no_cumple;
                return $carry;
            }, ['total_registros' => 0, 'cumple' => 0, 'no_cumple' => 0]);

            if ($total['total_registros'] > 0) {
                $total['porcentaje_cumplimiento'] = round(
                    ($total['cumple'] / $total['total_registros']) * 100,
                    2
                );
            } else {
                $total['porcentaje_cumplimiento'] = 0;
            }

            return response()->json([
                'success' => true,
                'message' => 'Cumplimiento por entidad obtenido correctamente',
                'data' => $resultado,
                'resumen_total' => $total
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al ejecutar el procedimiento: ' . $e->getMessage(),
            ], 500);
        }
    }
    public function listarEntidades()
    {
        try {
            $data = DB::connection('mysql_tiempos')->select('CALL SP_LISTAR_ENTIDADES()');
            return response()->json([
                'success' => true,
                'data' => $data
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * 🔹 Listar servicios por entidad (para segundo combo)
     */
    public function listarServicios(Request $request)
    {
        try {
            $entidad = $request->input('entidad', 'todos');
            $data = DB::connection('mysql_tiempos')
                ->select('CALL SP_LISTAR_SERVICIOS(?)', [$entidad]);

            return response()->json([
                'success' => true,
                'data' => $data
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * 🔹 Consultar cumplimiento por MAC + Entidad + Servicio
     */
    public function cumplimientoMacServicio(Request $request)
    {
        try {
            $nom_mac      = $request->input('nom_mac', 'todos');
            $entidad      = $request->input('entidad', 'todos');
            $tipo_tiempo  = $request->input('tipo_tiempo', 'espera');
            $fecha_inicio = $request->input('fecha_inicio', now()->toDateString());
            $fecha_fin    = $request->input('fecha_fin', now()->toDateString());

            $data = DB::connection('mysql_tiempos')
                ->select('CALL SP_CONSULTAR_CUMPLIMIENTO_MAC_SERVICIO_FAST(?, ?, ?, ?, ?)', [
                    $nom_mac,
                    $entidad,
                    $tipo_tiempo,
                    $fecha_inicio,
                    $fecha_fin
                ]);

            return response()->json([
                'success' => true,
                'data' => $data
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    } 
}
