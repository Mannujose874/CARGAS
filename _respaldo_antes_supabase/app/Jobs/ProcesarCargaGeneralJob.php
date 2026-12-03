<?php

namespace App\Jobs;

use App\Models\CargaHistorial;
use App\Services\CargaGeneralTablas;
use App\Services\GeneralTxtReader;
use App\Services\ParserGeneral;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ProcesarCargaGeneralJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Tiempo máximo de ejecución.
     */
    public int $timeout = 3600;

    /**
     * Tabla real que consulta el CRM y tablas auxiliares.
     * Los nombres salen de config/cargas.php (.env: CARGA_GENERAL_TABLA);
     * se fijan al crear el trabajo, así que cambiar el .env después
     * no afecta a una carga que ya está en cola.
     */
    private string $tabla;

    /** Tabla donde se carga el TXT en modo "reemplazar". */
    private string $tablaNueva;

    /** Versión anterior de la cartera, conservada tras un reemplazo. */
    private string $tablaRespaldo;

    /**
     * Cantidad de registros por INSERT.
     * 2,200 x 26 columnas = 57,200 placeholders (límite MySQL: 65,535).
     */
    private int $tamanoBloque = 2200;

    /**
     * Columnas esperadas.
     */
    private int $columnasEsperadas = 26;

    /**
     * Columnas que se actualizan cuando el modo es "agregar"
     * y un num_sub ya existe en la tabla.
     */
    private array $columnasActualizables = [
        'num_cre', 'nom_deu', 'prod_deu', 'sub_prod', 'rfc_deu', 'grupo',
        'buck_deu', 'num_cont', 'fech_ini_cont', 'ref_pag', 'tel_per', 'email',
        'nom_ref_p', 'num_ref_p', 'sal_pri', 'sal_sec', 'sal_ter', 'sal_cua',
        'dir_calle', 'dir_col', 'dir_mun', 'dir_est', 'agen_asig', 'fech_asig', 'fech_carg',
    ];

    /**
     * Constructor.
     *
     * $modo acepta:
     *   'reemplazar' -> se carga a una tabla temporal y, si todo sale bien,
     *                   se intercambia por la real en un solo paso
     *                   (los gestores nunca ven la cartera vacía o a medias).
     *   'agregar'    -> no se borra nada; se borran e insertan por num_sub (sin índice)
     *                   directamente sobre la tabla real.
     */
    public function __construct(
        public string $loteId,
        public string $rutaArchivo,
        public string $modo = 'reemplazar',
        public ?int $usuarioId = null,
        public ?string $conexion = null
    ) {
        // Base donde se aplica ESTA carga; se fija al crear el trabajo.
        $this->conexion = $conexion ?: CargaGeneralTablas::nombreConexion();

        $this->tabla = CargaGeneralTablas::tabla();
        $this->tablaNueva = CargaGeneralTablas::nueva();
        $this->tablaRespaldo = CargaGeneralTablas::respaldo();
    }

    /**
     * Conexión a la base donde está la cartera.
     */
    private function db(): Connection
    {
        return CargaGeneralTablas::db($this->conexion);
    }

    /**
     * Ejecutar carga GENERAL.
     *
     * FLUJO "reemplazar":
     *   1. Crear tabla temporal (misma estructura que la real).
     *   2. Leer, higienizar, validar e insertar en la temporal.
     *   3. Verificar totales.
     *   4. Intercambiar temporal <-> real (RENAME TABLE, atómico).
     *   5. Conservar la versión anterior como respaldo (_respaldo).
     *   Si algo falla, se borra la temporal y la real queda intacta.
     *
     * FLUJO "agregar":
     *   Igual, pero con upsert directo sobre la tabla real.
     */
    public function handle(
        GeneralTxtReader $reader,
        ParserGeneral $parser
    ): void {

        $cacheKey =
            "carga_general_progreso_{$this->loteId}";

        $bloque = [];

        $totalProcesados = 0;

        $totalInsertados = 0;

        $numeroBloque = 0;

        /*
         * Tabla donde se va a escribir en esta carga.
         */
        $destino =
            $this->modo === 'reemplazar'
                ? $this->tablaNueva
                : $this->tabla;

        try {

            /*
            |--------------------------------------------------------------------------
            | 1. PREPARAR
            |--------------------------------------------------------------------------
            */

            $this->verificarCancelacion();

            $this->actualizar($cacheKey, [
                'estado' =>
                    'preparando',

                'mensaje' =>
                    'Preparando el archivo para la carga...',

                'procesados' =>
                    0,

                'insertados' =>
                    0,

                'bloque_actual' =>
                    0,
            ]);

            if (!file_exists($this->rutaArchivo)) {

                throw new RuntimeException(
                    'No se encontró el archivo temporal de la carga.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 2. PREPARAR TABLA DESTINO
            |--------------------------------------------------------------------------
            |
            | En modo "reemplazar" NO se toca la tabla real todavía:
            | se crea una temporal vacía con la misma estructura.
            |
            | En modo "agregar" se escribe directo en la real.
            |
            */

            if ($this->modo === 'reemplazar') {

                $this->actualizar($cacheKey, [
                    'estado' =>
                        'limpiando_bd',

                    'mensaje' =>
                        'Preparando tabla temporal en el servidor del CRM...',
                ]);

                $this->db()->statement(
                    "DROP TABLE IF EXISTS `{$this->tablaNueva}`"
                );

                $this->db()->statement(
                    "CREATE TABLE `{$this->tablaNueva}` LIKE `{$this->tabla}`"
                );

            } else {

                $this->actualizar($cacheKey, [
                    'estado' =>
                        'preparando',

                    'mensaje' =>
                        'Modo agregar: se conservarán los registros existentes.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 3. PROCESAR TXT
            |--------------------------------------------------------------------------
            */

            $this->actualizar($cacheKey, [
                'estado' =>
                    'higienizando',

                'mensaje' =>
                    'Higienizando y preparando los registros...',
            ]);

            foreach (
                $reader->leerFilas(
                    $this->rutaArchivo
                ) as $fila
            ) {

                $datos =
                    $fila['datos'] ?? [];

                /*
                |--------------------------------------------------------------------------
                | Validar columnas
                |--------------------------------------------------------------------------
                */

                if (
                    count($datos)
                    < $this->columnasEsperadas
                ) {

                    throw new RuntimeException(
                        'Registro ' .
                        ($totalProcesados + 1) .
                        ': se esperaban ' .
                        $this->columnasEsperadas .
                        ' columnas y se recibieron ' .
                        count($datos) .
                        '.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | HIGIENIZACIÓN GENERAL
                |--------------------------------------------------------------------------
                */

                $datosLimpios = [];

                foreach (
                    $datos as $indice => $valor
                ) {

                    $datosLimpios[$indice] =
                        $parser->limpiarTexto(
                            $valor
                        );
                }

                /*
                |--------------------------------------------------------------------------
                | CONSTRUIR REGISTRO
                |--------------------------------------------------------------------------
                */

                $registro =
                    $this->construirRegistro(
                        $datosLimpios,
                        $parser
                    );

                /*
                |--------------------------------------------------------------------------
                | VALIDAR
                |--------------------------------------------------------------------------
                */

                $this->validarRegistro(
                    $registro,
                    $totalProcesados + 1
                );

                /*
                |--------------------------------------------------------------------------
                | AGREGAR AL BLOQUE
                |--------------------------------------------------------------------------
                */

                $bloque[] =
                    $registro;

                $totalProcesados++;

                /*
                |--------------------------------------------------------------------------
                | INSERTAR CADA 2,200
                |--------------------------------------------------------------------------
                */

                if (
                    count($bloque)
                    >= $this->tamanoBloque
                ) {

                    $numeroBloque++;

                    $cantidadInsertada =
                        $this->insertarBloque(
                            $bloque,
                            $numeroBloque,
                            $destino
                        );

                    $totalInsertados +=
                        $cantidadInsertada;

                    /*
                    |--------------------------------------------------------------------------
                    | ACTUALIZAR PROGRESO
                    |--------------------------------------------------------------------------
                    */

                    $this->actualizar(
                        $cacheKey,
                        [
                            'estado' =>
                                'insertando',

                            'mensaje' =>
                                "Bloque {$numeroBloque} insertado correctamente.",

                            'procesados' =>
                                $totalProcesados,

                            'insertados' =>
                                $totalInsertados,

                            'bloque_actual' =>
                                $numeroBloque,
                        ]
                    );

                    /*
                    |--------------------------------------------------------------------------
                    | LIBERAR MEMORIA
                    |--------------------------------------------------------------------------
                    */

                    $bloque = [];

                    gc_collect_cycles();
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 4. INSERTAR ÚLTIMO BLOQUE
            |--------------------------------------------------------------------------
            */

            if (!empty($bloque)) {

                $numeroBloque++;

                $cantidadInsertada =
                    $this->insertarBloque(
                        $bloque,
                        $numeroBloque,
                        $destino
                    );

                $totalInsertados +=
                    $cantidadInsertada;

                $this->actualizar(
                    $cacheKey,
                    [
                        'estado' =>
                            'insertando',

                        'mensaje' =>
                            "Último bloque {$numeroBloque} insertado correctamente.",

                        'procesados' =>
                            $totalProcesados,

                        'insertados' =>
                            $totalInsertados,

                        'bloque_actual' =>
                            $numeroBloque,
                    ]
                );

                $bloque = [];

                gc_collect_cycles();
            }

            /*
            |--------------------------------------------------------------------------
            | 5. VALIDAR RESULTADO
            |--------------------------------------------------------------------------
            */

            $this->actualizar(
                $cacheKey,
                [
                    'estado' =>
                        'validando',

                    'mensaje' =>
                        'Validando el resultado de la carga...',

                    'procesados' =>
                        $totalProcesados,

                    'insertados' =>
                        $totalInsertados,

                    'bloque_actual' =>
                        $numeroBloque,
                ]
            );

            /*
            |--------------------------------------------------------------------------
            | Verificar que todos los registros procesados
            | fueron insertados.
            |--------------------------------------------------------------------------
            */

            if (
                $totalProcesados !==
                $totalInsertados
            ) {

                throw new RuntimeException(
                    'Los totales de la carga no coinciden. ' .
                    'Procesados: ' .
                    $totalProcesados .
                    '. Insertados: ' .
                    $totalInsertados .
                    '.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Verificar directamente la BD (solo "reemplazar")
            |--------------------------------------------------------------------------
            |
            | En "reemplazar" la tabla temporal empezó vacía, así que su
            | conteo debe ser exactamente lo insertado.
            |
            | En "agregar" la tabla ya traía registros y un upsert puede
            | actualizar sin aumentar el conteo, así que no se compara.
            |
            */

            if ($this->modo === 'reemplazar') {

                $totalTemporal =
                    $this->db()
                        ->table($this->tablaNueva)
                        ->count();

                if ($totalTemporal !== $totalInsertados) {

                    throw new RuntimeException(
                        'La cantidad de registros en la tabla temporal no coincide. ' .
                        'Insertados: ' .
                        $totalInsertados .
                        '. Tabla temporal: ' .
                        $totalTemporal .
                        '.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | PUBLICAR: intercambio atómico temporal <-> real
                |--------------------------------------------------------------------------
                |
                | RENAME TABLE con varias tablas se ejecuta en un solo paso:
                | el CRM nunca ve la tabla vacía ni a medias.
                |
                */

                $this->actualizar(
                    $cacheKey,
                    [
                        'estado' =>
                            'validando',

                        'mensaje' =>
                            'Publicando la nueva cartera en el CRM...',
                    ]
                );

                // Se descarta el respaldo de la carga anterior y la cartera
                // actual pasa a ser el nuevo respaldo, todo en un solo RENAME.
                $this->db()->statement(
                    "DROP TABLE IF EXISTS `{$this->tablaRespaldo}`"
                );

                $this->db()->statement(
                    "RENAME TABLE `{$this->tabla}` TO `{$this->tablaRespaldo}`, " .
                    "`{$this->tablaNueva}` TO `{$this->tabla}`"
                );
            }

            $totalBD =
                $this->db()
                    ->table($this->tabla)
                    ->count();

            /*
            |--------------------------------------------------------------------------
            | 6. COMPLETADO
            |--------------------------------------------------------------------------
            */

            $this->actualizar(
                $cacheKey,
                [
                    'estado' =>
                        'completado',

                    'mensaje' =>
                        $this->modo === 'reemplazar'
                            ? 'Carga GENERAL completada correctamente (reemplazo total). La versión anterior quedó guardada como respaldo.'
                            : 'Carga GENERAL completada correctamente (se agregaron/actualizaron registros).',

                    'terminado' =>
                        true,

                    'total' =>
                        $totalProcesados,

                    'procesados' =>
                        $totalProcesados,

                    'insertados' =>
                        $totalInsertados,

                    'actualizados' =>
                        0,

                    'existentes' =>
                        0,

                    'sin_cambios' =>
                        0,

                    'total_bd' =>
                        $totalBD,

                    'bloque_actual' =>
                        $numeroBloque,

                    'bloques_totales' =>
                        $numeroBloque,

                    'coincide' =>
                        true,

                    'error' =>
                        null,
                ]
            );

        } catch (Throwable $e) {

            /*
            |--------------------------------------------------------------------------
            | ERROR
            |--------------------------------------------------------------------------
            |
            | En "reemplazar" se descarta la tabla temporal: la tabla real
            | (la que usan los gestores) queda exactamente como estaba.
            |
            */

            if ($this->modo === 'reemplazar') {

                try {

                    $this->db()->statement(
                        "DROP TABLE IF EXISTS `{$this->tablaNueva}`"
                    );

                } catch (Throwable $ignorar) {
                    // Si tampoco se puede limpiar, se reporta el error original.
                }
            }

            $this->actualizar(
                $cacheKey,
                [
                    'estado' =>
                        'error',

                    'terminado' =>
                        true,

                    'procesados' =>
                        $totalProcesados,

                    'insertados' =>
                        $totalInsertados,

                    'bloque_actual' =>
                        $numeroBloque,

                    'mensaje' =>
                        $this->modo === 'reemplazar'
                            ? 'La carga se detuvo debido a un error. La cartera actual no se modificó.'
                            : 'La carga se detuvo debido a un error.',

                    'error' =>
                        $this->obtenerMensajeError($e),
                ]
            );

            throw $e;

        } finally {

            /*
            |--------------------------------------------------------------------------
            | ELIMINAR ARCHIVO TEMPORAL
            |--------------------------------------------------------------------------
            */

            $rutaRelativa =
                "general/temp/{$this->loteId}.txt";

            if (
                Storage::exists(
                    $rutaRelativa
                )
            ) {

                Storage::delete(
                    $rutaRelativa
                );
            }
        }
    }

    /**
     * Si alguien canceló la carga desde la vista Procesos, se detiene aquí.
     * En modo "reemplazar" la cartera real no se ha tocado todavía.
     */
    private function verificarCancelacion(): void
    {
        if (Cache::get("carga_general_cancelar_{$this->loteId}")) {

            throw new RuntimeException(
                'La carga fue cancelada por un usuario.'
            );
        }
    }

    /**
     * Corta un texto a la longitud máxima de su columna,
     * para que nunca truene el INSERT por un valor más largo
     * de lo que la tabla permite.
     */
    private function truncar(?string $valor, int $maximo): ?string
    {
        if ($valor === null) {
            return null;
        }

        return mb_substr($valor, 0, $maximo);
    }

    /**
     * Construye un registro listo para insertar.
     */
    private function construirRegistro(
        array $datos,
        ParserGeneral $parser
    ): array {

        return [

            'num_cre' =>
                $datos[0] ?? null,

            'num_sub' =>
                $this->truncar($datos[1] ?? null, 35),

            'nom_deu' =>
                $this->truncar($parser->limpiarNombre($datos[2] ?? null), 75),

            'prod_deu' =>
                $this->truncar($datos[3] ?? null, 45),

            'sub_prod' =>
                $this->truncar($datos[4] ?? null, 25),

            'rfc_deu' =>
                $this->truncar($parser->limpiarRFC($datos[5] ?? null), 50),

            'grupo' =>
                $this->truncar($datos[6] ?? null, 75),

            'buck_deu' =>
                $this->truncar($datos[7] ?? null, 25),

            'num_cont' =>
                $this->truncar($datos[8] ?? null, 25),

            'fech_ini_cont' =>
                $parser->limpiarFecha($datos[9] ?? null),

            'ref_pag' =>
                $this->truncar($datos[10] ?? null, 25),

            'tel_per' =>
                $parser->limpiarTelefono($datos[11] ?? null),

            'email' =>
                $this->truncar($parser->limpiarEmail($datos[12] ?? null), 75),

            'nom_ref_p' =>
                $this->truncar($parser->limpiarNombre($datos[13] ?? null), 75),

            'num_ref_p' =>
                $parser->limpiarTelefono($datos[14] ?? null),

            'sal_pri' =>
                $parser->limpiarSaldo($datos[15] ?? null),

            'sal_sec' =>
                $parser->limpiarSaldo($datos[16] ?? null),

            'sal_ter' =>
                $parser->limpiarSaldo($datos[17] ?? null),

            'sal_cua' =>
                $parser->limpiarSaldo($datos[18] ?? null),

            'dir_calle' =>
                $this->truncar($parser->limpiarDireccion($datos[19] ?? null), 200),

            'dir_col' =>
                $this->truncar($parser->limpiarDireccion($datos[20] ?? null), 60),

            'dir_mun' =>
                $this->truncar($parser->limpiarDireccion($datos[21] ?? null), 60),

            'dir_est' =>
                $this->truncar($parser->limpiarDireccion($datos[22] ?? null), 60),

            'agen_asig' =>
                $this->truncar($datos[23] ?? null, 35),

            'fech_asig' =>
                $parser->limpiarFecha($datos[24] ?? null),

            'fech_carg' =>
                $parser->limpiarFecha($datos[25] ?? null),
        ];
    }

    /**
     * Insertar (o upsert, en modo "agregar") un bloque completo
     * en la tabla destino de la conexión del CRM.
     */
    private function insertarBloque(
        array $bloque,
        int $numeroBloque,
        string $destino
    ): int {

        if (empty($bloque)) {
            return 0;
        }

        $this->verificarCancelacion();

        try {

            if ($this->modo === 'agregar') {

                /*
                |--------------------------------------------------------------------------
                | AGREGAR / ACTUALIZAR por num_sub (sin requerir índice)
                |--------------------------------------------------------------------------
                |
                | La tabla del CRM no tiene PRIMARY/UNIQUE en num_sub, así que
                | no se puede usar upsert. En su lugar, dentro de una transacción:
                |   1. Se borran los num_sub del bloque que ya existan.
                |   2. Se insertan los registros nuevos del bloque.
                | Si algo falla, el bloque se revierte completo.
                |
                */

                $subcreditos = array_values(array_unique(
                    array_column($bloque, 'num_sub')
                ));

                $this->db()->transaction(function () use ($destino, $subcreditos, $bloque) {

                    $this->db()
                        ->table($destino)
                        ->whereIn('num_sub', $subcreditos)
                        ->delete();

                    $this->db()->table($destino)->insert($bloque);
                });

            } else {

                $this->db()->table($destino)->insert($bloque);
            }

        } catch (Throwable $e) {

            throw new RuntimeException(
                "Error al insertar el bloque " .
                $numeroBloque .
                ": " .
                $e->getMessage(),
                0,
                $e
            );
        }

        return count($bloque);
    }

    /**
     * Validaciones básicas del registro.
     */
    private function validarRegistro(
        array $registro,
        int $numeroRegistro
    ): void {

        /*
        |--------------------------------------------------------------------------
        | Validar saldos
        |--------------------------------------------------------------------------
        */

        $saldos = [
            'sal_pri' =>
                $registro['sal_pri'],

            'sal_sec' =>
                $registro['sal_sec'],

            'sal_ter' =>
                $registro['sal_ter'],

            'sal_cua' =>
                $registro['sal_cua'],
        ];

        foreach (
            $saldos as $campo => $valor
        ) {

            if ($valor === null) {
                continue;
            }

            if (!is_numeric($valor)) {

                throw new RuntimeException(
                    "Registro {$numeroRegistro}: " .
                    "el campo {$campo} contiene " .
                    "un valor no numérico."
                );
            }

            $numero =
                (float) $valor;

            if (!is_finite($numero)) {

                throw new RuntimeException(
                    "Registro {$numeroRegistro}: " .
                    "el campo {$campo} contiene " .
                    "un valor inválido."
                );
            }

            if ($numero > 3.0e38) {

                throw new RuntimeException(
                    "Registro {$numeroRegistro}: " .
                    "el campo {$campo} contiene " .
                    "un valor fuera de rango: " .
                    $numero
                );
            }

            if ($numero < 0) {

                throw new RuntimeException(
                    "Registro {$numeroRegistro}: " .
                    "el campo {$campo} contiene " .
                    "un valor negativo: " .
                    $numero
                );
            }
        }
    }

    /**
     * Actualizar progreso en Cache y dejar rastro
     * persistente en la tabla cargas_historial
     * (conexión por defecto = base local del proyecto;
     * usada por las vistas de Procesos y Logs).
     */
    private function actualizar(
        string $cacheKey,
        array $cambios
    ): void {

        $actual =
            Cache::get(
                $cacheKey,
                []
            );

        $nuevo = array_merge(
            $actual,
            $cambios
        );

        Cache::put(
            $cacheKey,
            $nuevo,
            now()->addHours(4)
        );

        try {

            CargaHistorial::updateOrCreate(
                ['lote_id' => $this->loteId],
                [
                    'cartera' => 'general',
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

            /*
             * Si el historial no se puede guardar, no se detiene la carga.
             */
        }
    }

    /**
     * Obtener mensaje del error.
     */
    private function obtenerMensajeError(
        Throwable $e
    ): string {

        return $e->getMessage();
    }
}