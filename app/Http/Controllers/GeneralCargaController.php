<?php

namespace App\Http\Controllers;

use App\Jobs\ProcesarCargaGeneralJob;
use App\Models\CargaHistorial;
use App\Services\CargaGeneralTablas;
use App\Services\GeneralTxtReader;
use App\Services\ParserGeneral;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class GeneralCargaController extends Controller
{
    /**
     * Cantidad de registros por bloque.
     */
    private int $tamanoBloque = 3000;

    /**
     * Cantidad de columnas esperadas en GENERAL.
     */
    private int $columnasEsperadas = 26;

    /**
     * Pantalla principal.
     */
    public function index()
    {
        return view('general.carga');
    }

    /**
     * Analiza el TXT sin modificar la base de datos.
     *
     * Aquí NO se consulta la BD.
     * Solamente:
     * - guarda el archivo temporal
     * - cuenta registros
     * - identifica subcarteras
     * - valida que existan 26 columnas
     */
    public function preview(
        Request $request,
        GeneralTxtReader $reader,
        ParserGeneral $parser
    ) {
        set_time_limit(0);

        $request->validate([
            'archivo' => [
                'required',
                'file',
                'mimes:txt',
                'max:51200',
            ],
        ]);

        $archivo = $request->file('archivo');

        $loteId = (string) Str::uuid();

        $rutaRelativa = "general/temp/{$loteId}.txt";

        Storage::putFileAs(
            'general/temp',
            $archivo,
            "{$loteId}.txt"
        );

        $rutaArchivo = Storage::path($rutaRelativa);

        try {
            $analisis = $this->analizarArchivo(
                $reader,
                $parser,
                $rutaArchivo
            );
        } catch (RuntimeException $e) {

            Storage::delete($rutaRelativa);

            return response()->json([
                'ok' => false,
                'error' => $e->getMessage(),
            ], 422);

        } catch (\Throwable $e) {

            Storage::delete($rutaRelativa);

            return response()->json([
                'ok' => false,
                'error' =>
                    'Error al analizar el archivo: ' .
                    $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'ok' => true,

            'lote_id' => $loteId,

            'archivo' =>
                $archivo->getClientOriginalName(),

            'registros_detectados' =>
                $analisis['total'],

            'subcarteras' =>
                $analisis['subcarteras'],

            /*
             * Estos valores se mantienen para compatibilidad
             * con la vista, pero ya NO representan comparación
             * contra la BD.
             */
            'nuevos' =>
                $analisis['total'],

            'existentes' => 0,

            'cambiarian' => 0,

            'sin_cambios' => 0,

            /*
             * Datos para que quien sube el archivo compare contra lo
             * que hay hoy en la cartera antes de confirmar.
             */
            'registros_actuales' =>
                CargaGeneralTablas::registrosActuales(),

            'tabla_destino' =>
                CargaGeneralTablas::tabla() . ' (' .
                implode(' + ', array_map(
                    fn ($c) => CargaGeneralTablas::etiquetaConexion($c),
                    CargaGeneralTablas::conexiones()
                )) . ')',

            'es_produccion' =>
                CargaGeneralTablas::esProduccion(),
        ]);
    }

    /**
     * Analiza el archivo sin tocar la BD.
     */
    private function analizarArchivo(
        GeneralTxtReader $reader,
        ParserGeneral $parser,
        string $rutaArchivo
    ): array {

        $total = 0;

        $subcarteras = [];

        foreach (
            $reader->leerFilas($rutaArchivo)
            as $numeroFila => $fila
        ) {

            $datos = $fila['datos'] ?? [];

            /*
             * GENERAL debe contener 26 columnas.
             */
            if (count($datos) < $this->columnasEsperadas) {

                throw new RuntimeException(
                    "Registro " .
                    ($numeroFila + 1) .
                    ": se esperaban " .
                    $this->columnasEsperadas .
                    " columnas y se recibieron " .
                    count($datos) .
                    "."
                );
            }

            /*
             * Limpiamos solamente para poder analizar
             * correctamente la subcartera.
             *
             * NO se inserta nada aquí.
             */
            $datosLimpios = [];

            foreach ($datos as $indice => $valor) {

                $datosLimpios[$indice] =
                    $parser->limpiarTexto($valor);
            }

            /*
             * La subcartera corresponde a la columna 4:
             * sub_prod
             */
            $subcartera =
                trim(
                    (string) (
                        $datosLimpios[4] ?? ''
                    )
                );

            if ($subcartera === '') {
                $subcartera = 'SIN_SUBCARTERA';
            }

            $subcarteras[$subcartera] =
                ($subcarteras[$subcartera] ?? 0) + 1;

            $total++;
        }

        arsort($subcarteras);

        return [
            'total' => $total,

            'subcarteras' => $subcarteras,
        ];
    }

    /**
     * Confirma la carga.
     *
     * El modo de carga ahora lo decide quien sube el archivo:
     *
     *   'reemplazar' -> se carga a una tabla temporal y se intercambia por la
     *                   real al terminar; la versión anterior queda de respaldo
     *   'agregar'    -> no se borra nada; se agregan/actualizan registros
     */
    public function confirmar(Request $request)
    {
        $request->validate([
            'lote_id' => [
                'required',
                'string',
            ],

            'total_registros' => [
                'required',
                'integer',
                'min:0',
            ],

            'modo' => [
                'nullable',
                'string',
                'in:reemplazar,agregar',
            ],
        ]);

        $loteId =
            $request->input('lote_id');

        $totalRegistros =
            (int) $request->input(
                'total_registros'
            );

        $modo =
            $request->input('modo','reemplazar');

        $rutaRelativa =
            "general/temp/{$loteId}.txt";

        /*
         * Verificar que el archivo temporal exista.
         */
        if (!Storage::exists($rutaRelativa)) {

            return response()->json([
                'ok' => false,

                'error' =>
                    'El archivo temporal ya no existe. ' .
                    'Vuelve a subirlo.',
            ], 404);
        }

        /*
         * Solo una carga a la vez: si hay otra en curso, no se acepta.
         * Una carga sin avance por más de N minutos se considera detenida
         * y ya no bloquea.
         */
        $enCurso = CargaHistorial::where('cartera', 'general')
            ->where('terminado', false)
            ->where('lote_id', '!=', $loteId)
            ->where(
                'updated_at',
                '>=',
                now()->subMinutes(CargaGeneralTablas::minutosSinAvance())
            )
            ->latest('updated_at')
            ->first();

        if ($enCurso) {

            return response()->json([
                'ok' => false,

                'error' =>
                    'Ya hay una carga en curso (iniciada ' .
                    $enCurso->created_at?->diffForHumans() .
                    '). Espera a que termine o cancélala desde Procesos.',
            ], 409);
        }

        /*
         * Bases donde se aplicará la carga (la primera es la principal).
         * Si alguna no responde, no se manda nada a la cola.
         */
        $conexiones = CargaGeneralTablas::conexiones();

        foreach ($conexiones as $conexion) {
            $falla = CargaGeneralTablas::probar($conexion);

            if ($falla !== null) {
                return response()->json([
                    'ok' => false,
                    'error' => $falla,
                ], 422);
            }
        }

        /*
         * Número de bloques de 2,200 (igual que el Job).
         */
        $bloquesTotales =
            $totalRegistros > 0
                ? (int) ceil(
                    $totalRegistros /
                    2200
                )
                : 0;

        /*
         * Crear estado inicial.
         */
        Cache::put(
            "carga_general_progreso_{$loteId}",
            [
                'estado' =>
                    'en_cola',

                'mensaje' =>
                    'La carga fue confirmada y está esperando procesamiento.',

                'modo_carga' =>
                    $modo,

                'procesados' =>
                    0,

                'total' =>
                    $totalRegistros,

                'insertados' =>
                    0,

                'actualizados' =>
                    0,

                'existentes' =>
                    0,

                'sin_cambios' =>
                    0,

                'bloque_actual' =>
                    0,

                'bloques_totales' =>
                    $bloquesTotales,

                'terminado' =>
                    false,

                'error' =>
                    null,
            ],
            now()->addHours(4)
        );

        /*
         * Se registra la carga desde ya (estado "en cola"), para que
         * aparezca en Procesos y bloquee otras cargas simultáneas.
         */
        CargaHistorial::updateOrCreate(
            ['lote_id' => $loteId],
            [
                'cartera' => 'general',
                'modo' => $modo,
                'estado' => 'en_cola',
                'mensaje' => 'La carga fue confirmada y está esperando procesamiento.',
                'procesados' => 0,
                'insertados' => 0,
                'total' => $totalRegistros,
                'terminado' => false,
                'error' => null,
                'usuario_id' => auth()->id(),
            ]
        );

        /*
         * Cada base adicional recibe su propia carga (lote y copia del
         * archivo propios), así se pueden ver y cancelar por separado en
         * Procesos. Las copias se hacen antes de encolar, porque cada
         * carga borra su archivo al terminar.
         */
        $lotes = [$loteId => $conexiones[0]];

        foreach (array_slice($conexiones, 1) as $conexion) {
            $loteExtra = (string) Str::uuid();

            Storage::copy($rutaRelativa, "general/temp/{$loteExtra}.txt");

            CargaHistorial::create([
                'lote_id' => $loteExtra,
                'cartera' => 'general',
                'modo' => $modo,
                'estado' => 'en_cola',
                'mensaje' => 'Carga en la base ' .
                    CargaGeneralTablas::etiquetaConexion($conexion) .
                    ' esperando procesamiento.',
                'procesados' => 0,
                'insertados' => 0,
                'total' => $totalRegistros,
                'terminado' => false,
                'error' => null,
                'usuario_id' => auth()->id(),
            ]);

            $lotes[$loteExtra] = $conexion;
        }

        /*
         * Enviamos lote, archivo, modo, usuario y la base de cada carga.
         */
        foreach ($lotes as $lote => $conexion) {
            ProcesarCargaGeneralJob::dispatch(
                $lote,
                Storage::path("general/temp/{$lote}.txt"),
                $modo,
                auth()->id(),
                $conexion
            );
        }

        return response()->json([
            'ok' => true,

            'lote_id' =>
                $loteId,

            'modo' =>
                $modo,

            'mensaje' =>
                'Carga enviada al procesamiento.',
        ]);
    }

    /**
     * Devuelve el estado actual de la carga.
     */
    public function estado(string $id)
    {
        $progreso =
            Cache::get(
                "carga_general_progreso_{$id}"
            );

        if (!$progreso) {

            return response()->json([
                'ok' => false,

                'error' =>
                    'No hay progreso registrado para ese lote.',
            ], 404);
        }

        return response()->json(
            [
                'ok' => true,
            ] + $progreso
        );
    }
}
