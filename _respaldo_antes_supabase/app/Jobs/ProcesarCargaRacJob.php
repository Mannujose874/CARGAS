<?php

namespace App\Jobs;

use App\Models\CargaHistorial;
use App\Services\CargaRacTablas;
use App\Services\ParserGeneral;
use App\Services\RacTxtReader;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Carga de la cartera RAC.
 *
 * RAC se compone de varias subcarteras, que se identifican por agen_asig
 * (TIENDAS, CHARGE OFF, DISPUTAS, ...). Cada carga arma una tabla temporal y,
 * si todo sale bien, la intercambia por la real en un solo RENAME; la versión
 * anterior queda como respaldo (<tabla>_respaldo). Si algo falla, la real no
 * se toca. Modos:
 *
 *  - "subcartera" (normal): reemplaza SOLO las subcarteras (agen_asig) que
 *    vienen en el archivo; el resto de la cartera se conserva igual.
 *  - "total": reemplaza TODA la cartera RAC por el contenido del archivo.
 *
 * Valores que no caben o no son válidos (fechas, números fuera de rango, etc.)
 * se guardan vacíos (NULL) y se cuentan; el total aparece en el mensaje final
 * y el detalle de los primeros casos queda en laravel.log.
 */
class ProcesarCargaRacJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;

    private string $tabla;
    private string $tablaNueva;
    private string $tablaRespaldo;

    /** 2,200 x 23 columnas = 50,600 placeholders (límite MySQL: 65,535). */
    private int $tamanoBloque = 2200;

    /** Avisos por tipo de problema y primeros ejemplos. */
    private array $avisos = [];

    /** Subcarteras (agen_asig) que trae el archivo: minúsculas => valor original. */
    private array $subcarteras = [];

    /** Largo máximo real de cada columna de texto, leído de la tabla. */
    private array $limites = [];
    private array $ejemplos = [];

    public function __construct(
        public string $loteId,
        public string $rutaArchivo,
        public string $modo = 'subcartera',
        public ?int $usuarioId = null,
        public ?string $conexion = null
    ) {
        $this->tabla = CargaRacTablas::tabla();
        $this->tablaNueva = CargaRacTablas::nueva();
        $this->tablaRespaldo = CargaRacTablas::respaldo();
        $this->conexion = $conexion ?: CargaRacTablas::nombreConexion();
    }

    private function db(): Connection
    {
        return CargaRacTablas::db($this->conexion);
    }

    public function handle(RacTxtReader $reader, ParserGeneral $parser): void
    {
        $cacheKey = "carga_general_progreso_{$this->loteId}";

        $bloque = [];
        $totalProcesados = 0;
        $totalInsertados = 0;
        $numeroBloque = 0;

        $destino = $this->tablaNueva;
        $conservados = 0;

        try {

            $this->verificarCancelacion();

            $this->actualizar($cacheKey, [
                'estado' => 'preparando',
                'mensaje' => 'Preparando el archivo para la carga...',
                'procesados' => 0,
                'insertados' => 0,
                'bloque_actual' => 0,
            ]);

            if (!file_exists($this->rutaArchivo)) {
                throw new RuntimeException('No se encontró el archivo temporal de la carga.');
            }

            $this->actualizar($cacheKey, [
                'estado' => 'limpiando_bd',
                'mensaje' => 'Preparando tabla temporal...',
            ]);

            $this->cargarLimites();

            $this->db()->statement("DROP TABLE IF EXISTS `{$this->tablaNueva}`");
            $this->db()->statement("CREATE TABLE `{$this->tablaNueva}` LIKE `{$this->tabla}`");

            $this->actualizar($cacheKey, [
                'estado' => 'higienizando',
                'mensaje' => 'Leyendo y limpiando los registros...',
            ]);

            foreach ($reader->leerFilas($this->rutaArchivo) as $fila) {

                $datos = $fila['datos'];

                if (count($datos) < count(RacTxtReader::COLUMNAS)) {
                    throw new RuntimeException(
                        'Línea ' . $fila['linea'] . ': se esperaban ' .
                        count(RacTxtReader::COLUMNAS) . ' columnas y se recibieron ' .
                        count($datos) . '.'
                    );
                }

                $limpios = [];
                foreach (RacTxtReader::COLUMNAS as $i => $nombre) {
                    $limpios[$nombre] = $parser->limpiarTexto($datos[$i] ?? null);
                }

                $registro = $this->construirRegistro($limpios, $fila['linea']);

                if ($registro['num_sub'] === null) {
                    throw new RuntimeException(
                        'Línea ' . $fila['linea'] . ': el subcrédito (num_sub) viene vacío.'
                    );
                }

                if ($registro['agen_asig'] === null) {
                    throw new RuntimeException(
                        'Línea ' . $fila['linea'] . ': agen_asig viene vacío. ' .
                        'Sin él no se sabe a qué subcartera pertenece el registro.'
                    );
                }

                $this->subcarteras[mb_strtolower($registro['agen_asig'])] ??= $registro['agen_asig'];

                $bloque[] = $registro;
                $totalProcesados++;

                if (count($bloque) >= $this->tamanoBloque) {
                    $numeroBloque++;
                    $totalInsertados += $this->insertarBloque($bloque, $numeroBloque, $destino);

                    $this->actualizar($cacheKey, [
                        'estado' => 'insertando',
                        'mensaje' => "Bloque {$numeroBloque} insertado correctamente.",
                        'procesados' => $totalProcesados,
                        'insertados' => $totalInsertados,
                        'bloque_actual' => $numeroBloque,
                    ]);

                    $bloque = [];
                    gc_collect_cycles();
                }
            }

            if (!empty($bloque)) {
                $numeroBloque++;
                $totalInsertados += $this->insertarBloque($bloque, $numeroBloque, $destino);

                $this->actualizar($cacheKey, [
                    'estado' => 'insertando',
                    'mensaje' => "Último bloque {$numeroBloque} insertado correctamente.",
                    'procesados' => $totalProcesados,
                    'insertados' => $totalInsertados,
                    'bloque_actual' => $numeroBloque,
                ]);

                $bloque = [];
            }

            if ($totalProcesados === 0) {
                throw new RuntimeException('El archivo no tiene registros.');
            }

            $this->actualizar($cacheKey, [
                'estado' => 'validando',
                'mensaje' => 'Validando el resultado de la carga...',
                'procesados' => $totalProcesados,
                'insertados' => $totalInsertados,
                'bloque_actual' => $numeroBloque,
            ]);

            $this->verificarCancelacion();

            if ($totalProcesados !== $totalInsertados) {
                throw new RuntimeException(
                    "Los totales no coinciden. Procesados: {$totalProcesados}. Insertados: {$totalInsertados}."
                );
            }

            $esperado = $totalInsertados;

            if ($this->modo === 'subcartera') {

                $this->actualizar($cacheKey, [
                    'estado' => 'validando',
                    'mensaje' => 'Conservando las demás subcarteras de RAC...',
                ]);

                $lista = array_values($this->subcarteras);
                $marcas = implode(',', array_fill(0, count($lista), '?'));
                $cols = implode(',', array_map(fn ($c) => "`{$c}`", RacTxtReader::COLUMNAS));

                $conservados = $this->db()->affectingStatement(
                    "INSERT INTO `{$this->tablaNueva}` ({$cols}) " .
                    "SELECT {$cols} FROM `{$this->tabla}` " .
                    "WHERE agen_asig IS NULL OR agen_asig NOT IN ({$marcas})",
                    $lista
                );

                $esperado += $conservados;
            }

            $totalTemporal = $this->db()->table($this->tablaNueva)->count();

            if ($totalTemporal !== $esperado) {
                throw new RuntimeException(
                    "La tabla temporal no coincide. Esperados: {$esperado}. Tabla temporal: {$totalTemporal}."
                );
            }

            $this->verificarCancelacion();

            $this->actualizar($cacheKey, [
                'estado' => 'validando',
                'mensaje' => 'Publicando la nueva cartera RAC...',
            ]);

            // La versión actual pasa a ser el respaldo, todo en un solo RENAME.
            $this->db()->statement("DROP TABLE IF EXISTS `{$this->tablaRespaldo}`");
            $this->db()->statement(
                "RENAME TABLE `{$this->tabla}` TO `{$this->tablaRespaldo}`, " .
                "`{$this->tablaNueva}` TO `{$this->tabla}`"
            );

            $totalBD = $this->db()->table($this->tabla)->count();

            $nota = $this->resumenAvisos();

            $this->actualizar($cacheKey, [
                'estado' => 'completado',
                'mensaje' => ($this->modo === 'subcartera'
                    ? 'Carga RAC completada. Se reemplazaron: ' . implode(', ', $this->subcarteras) .
                        '. Se conservaron ' . number_format($conservados) . ' registros de las demás subcarteras.'
                    : 'Carga RAC completada (reemplazo total).') .
                    ' La versión anterior quedó como respaldo.' . $nota,
                'terminado' => true,
                'total' => $totalProcesados,
                'procesados' => $totalProcesados,
                'insertados' => $totalInsertados,
                'total_bd' => $totalBD,
                'bloque_actual' => $numeroBloque,
                'bloques_totales' => $numeroBloque,
                'coincide' => true,
                'error' => null,
            ]);

        } catch (Throwable $e) {

            try {
                $this->db()->statement("DROP TABLE IF EXISTS `{$this->tablaNueva}`");
            } catch (Throwable $ignorar) {
                // Se reporta el error original.
            }

            $this->actualizar($cacheKey, [
                'estado' => 'error',
                'terminado' => true,
                'procesados' => $totalProcesados,
                'insertados' => $totalInsertados,
                'bloque_actual' => $numeroBloque,
                'mensaje' => 'La carga se detuvo por un error. La cartera RAC actual no se modificó.',
                'error' => $e->getMessage(),
            ]);

            throw $e;

        } finally {

            $rutaRelativa = "rac/temp/{$this->loteId}.txt";

            if (Storage::exists($rutaRelativa)) {
                Storage::delete($rutaRelativa);
            }
        }
    }

    /* ------------------------------------------------------------------
     |  Construcción del registro (tipos de la tabla subcreditos_rac)
     * ------------------------------------------------------------------ */

    private function construirRegistro(array $d, int $linea): array
    {
        // En dirección, "0" significa "sin dato", pero se guarda tal cual viene.
        $dir = fn (?string $v): ?string => $v;

        // Excel convierte números largos a notación científica (1.00E+13).
        // Se guarda tal cual viene (el dato bueno está en el archivo original)
        // y se cuenta para avisar.
        $paquete = $d['num_cont_paq'];
        if ($paquete !== null && preg_match('/^\d+(\.\d+)?E[+-]?\d+$/i', $paquete)) {
            $this->aviso('num_cont_paq en notación científica (se guardó tal cual)', $linea, $paquete);
        }

        $fechaCarga = $this->fecha($d['fech_carg'], 'fech_carg', $linea) ?? date('Y-m-d');

        return [
            'num_cre'       => $this->entero($d['num_cre'], 'num_cre', $linea, '18446744073709551615'),
            'num_sub'       => $this->texto($d['num_sub'], 35, 'num_sub', $linea),
            'nom_deu'       => $this->texto($d['nom_deu'], 75, 'nom_deu', $linea),
            'prod_deu'      => $this->texto($d['prod_deu'], 25, 'prod_deu', $linea),
            'num_cont'      => $this->texto($d['num_cont'], 15, 'num_cont', $linea),
            'fech_ini_cont' => $this->fecha($d['fech_ini_cont'], 'fech_ini_cont', $linea),
            'fech_fin_cont' => $this->fecha($d['fech_fin_cont'], 'fech_fin_cont', $linea),
            'num_cont_paq'  => $this->texto($paquete, 15, 'num_cont_paq', $linea),
            'cant_prod'     => $this->entero($d['cant_prod'], 'cant_prod', $linea, '255'),
            'desc_prod'     => $this->texto($d['desc_prod'], 150, 'desc_prod', $linea),
            'ren_tot'       => $this->decimal($d['ren_tot'], 'ren_tot', $linea),
            'of_epo'        => $this->decimal($d['of_epo'], 'of_epo', $linea),
            'of_val_rem'    => $this->decimal($d['of_val_rem'], 'of_val_rem', $linea),
            'dias'          => $this->entero($d['dias'], 'dias', $linea, '4294967295'),
            'region'        => $this->entero($d['region'], 'region', $linea, '4294967295'),
            'tienda'        => $this->entero($d['tienda'], 'tienda', $linea, '4294967295'),
            'dir_calle'     => $this->texto($dir($d['dir_calle']), 60, 'dir_calle', $linea),
            'dir_col'       => $this->texto($dir($d['dir_col']), 60, 'dir_col', $linea),
            'dir_mun'       => $this->texto($dir($d['dir_mun']), 60, 'dir_mun', $linea),
            'dir_est'       => $this->texto($dir($d['dir_est']), 60, 'dir_est', $linea),
            'agen_asig'     => $this->texto($d['agen_asig'], 35, 'agen_asig', $linea),
            'fech_asig'     => $this->fecha($d['fech_asig'], 'fech_asig', $linea),
            'fech_carg'     => $fechaCarga,
        ];
    }

    private function texto(?string $valor, int $maximo, string $campo, int $linea): ?string
    {
        if ($valor === null) {
            return null;
        }

        $maximo = $this->limites[$campo] ?? $maximo;

        if (mb_strlen($valor) > $maximo) {
            $this->aviso("{$campo} recortado a {$maximo} caracteres", $linea, $valor);

            return mb_substr($valor, 0, $maximo);
        }

        return $valor;
    }

    /** Entero sin signo; vacío -> NULL; inválido o fuera de rango -> NULL + aviso. */
    private function entero(?string $valor, string $campo, int $linea, string $maximo): ?string
    {
        if ($valor === null) {
            return null;
        }

        $v = str_replace(',', '', trim($valor));

        // "12.0" se acepta como 12.
        if (preg_match('/^(\d+)\.0+$/', $v, $m)) {
            $v = $m[1];
        }

        if (!preg_match('/^\d+$/', $v)) {
            $this->aviso("{$campo} no es un entero válido (quedó vacío)", $linea, $valor);

            return null;
        }

        $v = ltrim($v, '0');
        $v = $v === '' ? '0' : $v;

        if (strlen($v) > strlen($maximo) || (strlen($v) === strlen($maximo) && strcmp($v, $maximo) > 0)) {
            $this->aviso("{$campo} fuera de rango (quedó vacío)", $linea, $valor);

            return null;
        }

        return $v;
    }

    /** Número decimal sin signo (columna FLOAT UNSIGNED). */
    private function decimal(?string $valor, string $campo, int $linea): ?float
    {
        if ($valor === null) {
            return null;
        }

        $v = str_replace(',', '', trim($valor));

        if (!preg_match('/^\d+(\.\d+)?$/', $v)) {
            $this->aviso("{$campo} no es un número válido o es negativo (quedó vacío)", $linea, $valor);

            return null;
        }

        $n = (float) $v;

        if (!is_finite($n) || $n > 3.0e38) {
            $this->aviso("{$campo} fuera de rango (quedó vacío)", $linea, $valor);

            return null;
        }

        return $n;
    }

    /** Fechas dd/mm/aaaa (también acepta aaaa-mm-dd). Devuelve aaaa-mm-dd. */
    private function fecha(?string $valor, string $campo, int $linea): ?string
    {
        if ($valor === null) {
            return null;
        }

        foreach (['d/m/Y', 'Y-m-d'] as $formato) {
            $f = \DateTime::createFromFormat('!' . $formato, trim($valor));
            $err = \DateTime::getLastErrors();

            if (
                $f !== false &&
                ($err === false || ($err['warning_count'] === 0 && $err['error_count'] === 0)) &&
                (int) $f->format('Y') >= 1900 && (int) $f->format('Y') <= 2100
            ) {
                return $f->format('Y-m-d');
            }
        }

        $this->aviso("{$campo} con fecha inválida (quedó vacía)", $linea, $valor);

        return null;
    }

    /* ------------------------------------------------------------------
     |  Avisos
     * ------------------------------------------------------------------ */

    private function aviso(string $tipo, int $linea, ?string $valor): void
    {
        $this->avisos[$tipo] = ($this->avisos[$tipo] ?? 0) + 1;

        if (($this->ejemplos[$tipo] ?? 0) < 3) {
            $this->ejemplos[$tipo] = ($this->ejemplos[$tipo] ?? 0) + 1;

            Log::warning("Carga RAC {$this->loteId} línea {$linea}: {$tipo}. Valor: " . var_export($valor, true));
        }
    }

    private function resumenAvisos(): string
    {
        if (!$this->avisos) {
            return '';
        }

        $partes = [];
        foreach ($this->avisos as $tipo => $cantidad) {
            $partes[] = number_format($cantidad) . ' × ' . $tipo;
        }

        return ' Avisos: ' . implode('; ', $partes) . '.';
    }

    /* ------------------------------------------------------------------
     |  Inserción y utilidades
     * ------------------------------------------------------------------ */

    private function insertarBloque(array $bloque, int $numeroBloque, string $destino): int
    {
        $this->verificarCancelacion();

        try {
            $this->db()->table($destino)->insert($bloque);
        } catch (Throwable $e) {
            throw new RuntimeException(
                "Error al insertar el bloque {$numeroBloque}: " . $e->getMessage(),
                0,
                $e
            );
        }

        return count($bloque);
    }

    /**
     * Largo máximo real de cada columna de texto, tomado de la tabla, para
     * que los valores se recorten al tamaño que de verdad tiene la columna
     * (si la columna se amplía, el sistema lo aprovecha sin cambios de código).
     */
    private function cargarLimites(): void
    {
        $filas = $this->db()->select(
            'SELECT COLUMN_NAME AS columna, CHARACTER_MAXIMUM_LENGTH AS largo
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
               AND CHARACTER_MAXIMUM_LENGTH IS NOT NULL',
            [$this->tabla]
        );

        foreach ($filas as $fila) {
            $this->limites[$fila->columna] = (int) $fila->largo;
        }
    }

    private function verificarCancelacion(): void
    {
        if (Cache::get("carga_general_cancelar_{$this->loteId}")) {
            throw new RuntimeException('La carga fue cancelada por un usuario.');
        }
    }

    /**
     * Progreso en Cache (mismas llaves que GENERAL, así Procesos puede
     * cancelar) y rastro persistente en cargas_historial.
     */
    private function actualizar(string $cacheKey, array $cambios): void
    {
        $nuevo = array_merge(Cache::get($cacheKey, []), $cambios);

        Cache::put($cacheKey, $nuevo, now()->addHours(4));

        try {
            CargaHistorial::updateOrCreate(
                ['lote_id' => $this->loteId],
                [
                    'cartera' => 'rac',
                    'modo' => $this->modo,
                    'usuario_id' => $this->usuarioId,
                    'estado' => $nuevo['estado'] ?? null,
                    'mensaje' => $nuevo['mensaje'] ?? null,
                    'procesados' => $nuevo['procesados'] ?? 0,
                    'insertados' => $nuevo['insertados'] ?? 0,
                    'total' => $nuevo['total'] ?? ($nuevo['procesados'] ?? 0),
                    'terminado' => $nuevo['terminado'] ?? false,
                    'error' => $nuevo['error'] ?? null,
                ]
            );
        } catch (Throwable $e) {
            // Si el historial no se puede guardar, la carga continúa.
        }
    }
}
