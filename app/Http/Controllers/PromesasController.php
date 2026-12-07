<?php

namespace App\Http\Controllers;

use App\Support\SqlCompat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PromesasController extends Controller
{
    /** Máximo de filas que se pintan en pantalla (el Excel siempre lleva todas) */
    private const MAX_PANTALLA = 3000;

    /** Valor especial del filtro de cartera: todas menos TIENDAS / PCO / MOTOS PCO */
    private const TODAS = '__todas__';
    private const EXCLUIDAS = ['TIENDAS', 'PCO', 'MOTOS PCO'];

    public function index(Request $request)
    {
        $f = $this->filtros($request);

        $filas = [];
        $error = null;
        try {
            $filas = $this->consultar($f);
        } catch (\Throwable $e) {
            report($e);
            $error = 'No se pudo consultar la información. Detalle: ' . $e->getMessage();
        }

        // Resumen por gestor
        $porGestor = [];
        foreach ($filas as $r) {
            $g = $r->nom_agen ?: '(sin gestor)';
            $porGestor[$g]['n']     = ($porGestor[$g]['n'] ?? 0) + 1;
            $porGestor[$g]['monto'] = ($porGestor[$g]['monto'] ?? 0) + (float) $r->monto_prom;
        }
        uasort($porGestor, fn ($a, $b) => $b['monto'] <=> $a['monto']);

        $montoTotal = array_sum(array_map(fn ($r) => (float) $r->monto_prom, $filas));
        $matriz = $this->matriz($filas, $f);

        return view('promesas.index', [
            'f'          => $f,
            'error'      => $error,
            'total'      => count($filas),
            'filas'      => array_slice($filas, 0, self::MAX_PANTALLA),
            'recortado'  => count($filas) > self::MAX_PANTALLA,
            'max'        => self::MAX_PANTALLA,
            'montoTotal' => $montoTotal,
            'promedio'   => $filas ? $montoTotal / count($filas) : 0,
            'porGestor'  => $porGestor,
            'matriz'     => $matriz,
            'carteras'   => $this->carteras(),
            'TODAS'      => self::TODAS,
        ]);
    }

    public function exportar(Request $request)
    {
        $f = $this->filtros($request);
        $filas = $this->consultar($f);

        return response()->streamDownload(function () use ($filas) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Subcrédito', 'Tienda', 'Contrato', 'Contrato paquete', 'Cliente', 'Cartera',
                           'Teléfono', 'Código', 'Gestor', 'Fecha gestión', 'Fecha promesa',
                           'Monto promesa', 'Comentario']);
            foreach ($filas as $r) {
                fputcsv($out, [$r->num_sub, $r->tienda, $r->num_cont, $r->num_cont_paq, $r->nom_deu,
                               $r->agen_asig, $r->tel_cont, $r->cod_res, $r->nom_agen, $r->fech_reg,
                               $r->fech_prom, $r->monto_prom, $r->com_gest]);
            }
            fclose($out);
        }, "promesas_{$f['desde']}_a_{$f['hasta']}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /* ───────────────────────── auxiliares ───────────────────────── */

    /**
     * Tabla cruzada: un renglón por gestor, una columna por día de promesa,
     * con la suma del monto prometido y totales por renglón y por columna.
     */
    private function matriz(array $filas, array $f): array
    {
        $celdas = [];      // [gestor][fecha] => monto
        $totGestor = [];
        $totFecha = [];
        $total = 0.0;

        foreach ($filas as $r) {
            $g = trim((string) $r->nom_agen) !== '' ? (string) $r->nom_agen : '(sin gestor)';
            $d = substr((string) $r->fech_prom, 0, 10);
            $m = (float) $r->monto_prom;

            $celdas[$g][$d] = ($celdas[$g][$d] ?? 0) + $m;
            $totGestor[$g] = ($totGestor[$g] ?? 0) + $m;
            $totFecha[$d] = ($totFecha[$d] ?? 0) + $m;
            $total += $m;
        }

        // Columnas: todos los días del rango; si el rango es muy largo, solo los días con datos.
        $dias = [];
        try {
            $ini = new \DateTimeImmutable($f['desde']);
            $fin = new \DateTimeImmutable($f['hasta']);
            if ($ini->diff($fin)->days <= 45) {
                for ($x = $ini; $x <= $fin; $x = $x->modify('+1 day')) {
                    $dias[] = $x->format('Y-m-d');
                }
            }
        } catch (\Throwable $e) {
            $dias = [];
        }
        if (!$dias) {
            $dias = array_keys($totFecha);
            sort($dias);
        }

        $fechas = array_map(fn ($d) => [
            'iso' => $d,
            'txt' => substr($d, 8, 2) . '/' . substr($d, 5, 2) . '/' . substr($d, 0, 4),
        ], $dias);

        ksort($celdas, SORT_NATURAL | SORT_FLAG_CASE);

        return [
            'fechas'    => $fechas,
            'gestores'  => $celdas,
            'totGestor' => $totGestor,
            'totFecha'  => $totFecha,
            'total'     => $total,
        ];
    }

    private function filtros(Request $request): array
    {
        $hoy = now('America/Mexico_City')->toDateString();

        $desde = $this->fecha($request->query('desde')) ?? $hoy;
        $hasta = $this->fecha($request->query('hasta')) ?? $desde;
        if ($hasta < $desde) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        $regDesde = $this->fecha($request->query('reg_desde'));
        $regHasta = $this->fecha($request->query('reg_hasta'));

        $codigo = $request->query('codigo', 'ambos');
        if (!in_array($codigo, ['ambos', 'PP', 'CP'], true)) {
            $codigo = 'ambos';
        }

        return [
            'desde'     => $desde,
            'hasta'     => $hasta,
            'reg_desde' => $regDesde,
            'reg_hasta' => $regHasta,
            'codigo'    => $codigo,
            'cartera'   => (string) $request->query('cartera', 'CHARGE OFF'),
            'gestor'    => trim((string) $request->query('gestor', '')),
            'cliente'   => trim((string) $request->query('cliente', '')),
        ];
    }

    private function fecha($s): ?string
    {
        if (!is_string($s) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
            return null;
        }
        [$y, $m, $d] = array_map('intval', explode('-', $s));
        return checkdate($m, $d, $y) ? $s : null;
    }

    /** Misma consulta que usabas, con los filtros comentados convertidos en opciones */
    private function consultar(array $f): array
    {
        $db = DB::connection();
        $masUnDia = SqlCompat::masUnDia($db);
        $like = SqlCompat::like($db);

        $sql = "
            SELECT s.num_sub, s.tienda, s.num_cont, s.num_cont_paq, s.nom_deu, s.agen_asig,
                   r.tel_cont, r.cod_res, r.nom_agen, r.fech_reg, r.fech_prom, r.monto_prom, r.com_gest
            FROM bujic474_workspace.comentarios_gestion r
            LEFT JOIN {$this->tablaRac()} s ON r.num_sub = s.num_sub
            WHERE r.prod_deu = 'RAC'
              AND r.monto_prom > 0
              AND r.fech_prom >= ?
              AND r.fech_prom <  {$masUnDia}";
        $b = [$f['desde'], $f['hasta']];

        if ($f['codigo'] === 'ambos') {
            $sql .= " AND r.cod_res IN ('PP', 'CP')";
        } else {
            $sql .= " AND r.cod_res = ?";
            $b[] = $f['codigo'];
        }

        if ($f['cartera'] === self::TODAS) {
            $sql .= " AND s.agen_asig NOT IN ('" . implode("','", self::EXCLUIDAS) . "')";
        } else {
            $sql .= " AND s.agen_asig = ?";
            $b[] = $f['cartera'];
        }

        if ($f['gestor'] !== '') {
            $sql .= " AND r.nom_agen {$like} ?";
            $b[] = '%' . $f['gestor'] . '%';
        }

        if ($f['cliente'] !== '') {
            $sql .= " AND (s.nom_deu {$like} ? OR s.num_sub {$like} ? OR s.num_cont {$like} ? OR s.num_cont_paq {$like} ?)";
            $like = '%' . $f['cliente'] . '%';
            array_push($b, $like, $like, $like, $like);
        }

        if ($f['reg_desde']) {
            $sql .= " AND r.fech_reg >= ?";
            $b[] = $f['reg_desde'];
        }
        if ($f['reg_hasta']) {
            $sql .= " AND r.fech_reg < {$masUnDia}";
            $b[] = $f['reg_hasta'];
        }

        $sql .= " ORDER BY r.nom_agen ASC, r.fech_reg ASC";

        return $db->select($sql, $b);
    }

    /** Misma tabla RAC que usa el resto del proyecto (config/cargas.php) */
    private function tablaRac(): string
    {
        $t = (string) config('cargas.rac.tabla', 'subcreditos_rac');
        return preg_match('/^[A-Za-z0-9_]+$/', $t) ? $t : 'subcreditos_rac';
    }

    /** Lista de carteras (agen_asig) para el filtro; se guarda 1 hora para no consultarla siempre */
    private function carteras(): array
    {
        try {
            return Cache::remember('promesas_carteras', 3600, function () {
                return DB::table($this->tablaRac())
                    ->whereNotNull('agen_asig')->where('agen_asig', '<>', '')
                    ->distinct()->orderBy('agen_asig')->pluck('agen_asig')->all();
            });
        } catch (\Throwable $e) {
            return ['CHARGE OFF'];
        }
    }
}
