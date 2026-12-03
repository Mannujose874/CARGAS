<?php

namespace App\Http\Controllers;

use App\Support\SqlCompat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AsistenciaController extends Controller
{
    private const DIAS = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

    /** Página del reporte */
    public function index(Request $request)
    {
        [$desde, $hasta, $buscar] = $this->filtros($request);

        $filas = [];
        $error = null;
        try {
            $filas = $this->consultar($desde, $hasta, $buscar);
        } catch (\Throwable $e) {
            report($e); // queda en storage/logs/laravel.log
            $error = 'No se pudo consultar la información. Detalle: ' . $e->getMessage();
        }

        $totalSeg = array_sum(array_column($filas, 'segundos'));

        return view('asistencia.index', [
            'filas'     => $filas,
            'desde'     => $desde,
            'hasta'     => $hasta,
            'buscar'    => $buscar,
            'error'     => $error,
            'usuarios'  => count(array_unique(array_column($filas, 'usuario'))),
            'total'     => $this->hms($totalSeg),
            'promedio'  => $this->hms($filas ? intdiv($totalSeg, count($filas)) : 0),
        ]);
    }

    /** Descarga a Excel (CSV que abre directo en Excel, con acentos) */
    public function exportar(Request $request)
    {
        [$desde, $hasta, $buscar] = $this->filtros($request);
        $filas = $this->consultar($desde, $hasta, $buscar);

        return response()->streamDownload(function () use ($filas) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Usuario', 'Fecha', 'Día', 'Primera hora', 'Última hora',
                           'Horas trabajadas', 'Horas (decimal)', 'Gestiones']);
            foreach ($filas as $f) {
                fputcsv($out, [$f['usuario'], $f['fecha'], $f['dia'], $f['primera'], $f['ultima'],
                               $f['horas'], $f['horas_dec'], $f['gestiones']]);
            }
            fclose($out);
        }, "asistencia_{$desde}_a_{$hasta}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /* ───────────────────────── auxiliares ───────────────────────── */

    private function filtros(Request $request): array
    {
        $hoy   = now('America/Mexico_City')->toDateString();
        $desde = $this->fecha($request->query('desde')) ?? $hoy;
        $hasta = $this->fecha($request->query('hasta')) ?? $desde;
        if ($hasta < $desde) {
            [$desde, $hasta] = [$hasta, $desde];
        }
        return [$desde, $hasta, trim((string) $request->query('buscar', ''))];
    }

    private function fecha($s): ?string
    {
        if (!is_string($s) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
            return null;
        }
        [$y, $m, $d] = array_map('intval', explode('-', $s));
        return checkdate($m, $d, $y) ? $s : null;
    }

    /**
     * Misma lógica que la consulta original (primer y último registro de cada
     * agente por día), con MIN/MAX + GROUP BY: mismo resultado, más rápida.
     */
    private function consultar(string $desde, string $hasta, string $buscar): array
    {
        $db = DB::connection();
        $segundos = SqlCompat::segundosEntre($db, 'MIN(ema.fech_reg)', 'MAX(ema.fech_reg)');
        $masUnDia = SqlCompat::masUnDia($db);
        $like = SqlCompat::like($db);

        $sql = "
            SELECT
                COALESCE(u.nombre, CONCAT('(sin nombre: ', ema.reg_agen, ')')) AS usuario,
                CAST(ema.fech_reg AS date) AS fecha,
                MIN(ema.fech_reg)  AS primera,
                MAX(ema.fech_reg)  AS ultima,
                {$segundos} AS segundos,
                COUNT(*)           AS gestiones
            FROM bujic474_workspace.comentarios_gestion AS ema
            LEFT JOIN bujic474_usuarios.usuarios AS u ON ema.reg_agen = u.usuario
            WHERE ema.fech_reg >= ?
              AND ema.fech_reg <  {$masUnDia}
              AND (? = '' OR u.nombre {$like} ? OR ema.reg_agen {$like} ?)
            GROUP BY ema.reg_agen, u.nombre, CAST(ema.fech_reg AS date)
            ORDER BY usuario ASC, fecha ASC";

        $patron = '%' . $buscar . '%';
        $rows = $db->select($sql, [$desde, $hasta, $buscar, $patron, $patron]);

        return array_map(function ($r) {
            $seg = (int) $r->segundos;
            return [
                'usuario'   => $r->usuario,
                'fecha'     => $r->fecha,
                'dia'       => self::DIAS[(int) date('w', strtotime($r->fecha))],
                'primera'   => substr($r->primera, 11, 8),
                'ultima'    => substr($r->ultima, 11, 8),
                'segundos'  => $seg,
                'horas'     => $this->hms($seg),
                'horas_dec' => round($seg / 3600, 2),
                'gestiones' => (int) $r->gestiones,
            ];
        }, $rows);
    }

    private function hms(int $s): string
    {
        return sprintf('%02d:%02d:%02d', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60);
    }
}
