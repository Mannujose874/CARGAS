<?php

namespace App\Http\Controllers;

use App\Jobs\ProcesarCargaRacJob;
use App\Models\CargaHistorial;
use App\Services\CargaGeneralTablas;
use App\Services\CargaRacTablas;
use App\Services\ParserGeneral;
use App\Services\RacTxtReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class RacCargaController extends Controller
{
    public function index()
    {
        return view('rac.carga');
    }

    /**
     * Analiza el TXT sin tocar la base de datos.
     */
    public function preview(Request $request, RacTxtReader $reader, ParserGeneral $parser)
    {
        set_time_limit(0);

        $request->validate([
            'archivo' => ['required', 'file', 'mimes:txt', 'max:51200'],
        ]);

        $archivo = $request->file('archivo');
        $loteId = (string) Str::uuid();
        $rutaRelativa = "rac/temp/{$loteId}.txt";

        Storage::putFileAs('rac/temp', $archivo, "{$loteId}.txt");

        try {
            $total = 0;
            $grupos = [];        // minúsculas => ['nombre' => original, 'registros' => n]
            $sinAsignacion = 0;
            $cientificas = 0;
            $columnas = count(RacTxtReader::COLUMNAS);

            foreach ($reader->leerFilas(Storage::path($rutaRelativa)) as $fila) {
                $datos = $fila['datos'];

                if (count($datos) < $columnas) {
                    throw new RuntimeException(
                        'Línea ' . $fila['linea'] . ': se esperaban ' . $columnas .
                        ' columnas y se recibieron ' . count($datos) . '.'
                    );
                }

                // RAC no trae subcartera: se identifica por agen_asig.
                $grupo = trim((string) $parser->limpiarTexto($datos[20] ?? null));

                if ($grupo === '') {
                    $sinAsignacion++;
                } else {
                    $llave = mb_strtolower($grupo);
                    $grupos[$llave] ??= ['nombre' => $grupo, 'registros' => 0];
                    $grupos[$llave]['registros']++;
                }

                $paquete = trim((string) $parser->limpiarTexto($datos[7] ?? null));
                if ($paquete !== '' && preg_match('/^\d+(\.\d+)?E[+-]?\d+$/i', $paquete)) {
                    $cientificas++;
                }

                $total++;
            }

            if ($sinAsignacion > 0) {
                throw new RuntimeException(
                    number_format($sinAsignacion) . ' registros vienen sin agen_asig. ' .
                    'Sin ese dato no se sabe a qué subcartera pertenecen; corrige el archivo.'
                );
            }

            uasort($grupos, fn ($a, $b) => $b['registros'] <=> $a['registros']);

        } catch (RuntimeException $e) {
            Storage::delete($rutaRelativa);

            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);

        } catch (\Throwable $e) {
            Storage::delete($rutaRelativa);

            return response()->json([
                'ok' => false,
                'error' => 'Error al analizar el archivo: ' . $e->getMessage(),
            ], 500);
        }

        // Lo que hay hoy en la cartera, por subcartera (base principal).
        $hoy = [];
        try {
            $filas = CargaRacTablas::db()
                ->table(CargaRacTablas::tabla())
                ->selectRaw('agen_asig, COUNT(*) AS registros')
                ->groupBy('agen_asig')
                ->get();

            foreach ($filas as $f) {
                $llave = mb_strtolower(trim((string) $f->agen_asig));
                $hoy[$llave] = ['nombre' => trim((string) $f->agen_asig), 'registros' => (int) $f->registros];
            }
        } catch (\Throwable $e) {
            $hoy = [];
        }

        $detalle = [];
        foreach ($grupos as $llave => $g) {
            $detalle[] = [
                'nombre' => $g['nombre'],
                'archivo' => $g['registros'],
                'hoy' => $hoy[$llave]['registros'] ?? 0,
            ];
        }

        $conservadas = [];
        foreach ($hoy as $llave => $g) {
            if (!isset($grupos[$llave])) {
                $conservadas[] = ['nombre' => $g['nombre'] === '' ? '(sin asignación)' : $g['nombre'], 'registros' => $g['registros']];
            }
        }

        $avisos = [];
        if ($cientificas > 0) {
            $avisos[] = number_format($cientificas) . ' registros traen num_cont_paq en notación científica ' .
                '(por ejemplo 1.00E+13). Se guardarán así; conviene corregir el archivo si los gestores lo necesitan.';
        }

        return response()->json([
            'ok' => true,
            'lote_id' => $loteId,
            'archivo' => $archivo->getClientOriginalName(),
            'registros_detectados' => $total,
            'subcarteras' => array_column($detalle, 'archivo', 'nombre'),
            'detalle_subcarteras' => $detalle,
            'subcarteras_conservadas' => $conservadas,
            'avisos' => $avisos,
            'registros_actuales' => CargaRacTablas::registrosActuales(),
            'tabla_destino' => CargaRacTablas::tabla() . ' (' .
                implode(' + ', array_map(
                    fn ($c) => CargaGeneralTablas::etiquetaConexion($c),
                    CargaRacTablas::conexiones()
                )) . ')',
            'es_produccion' => CargaRacTablas::esProduccion(),
        ]);
    }

    /**
     * Confirma la carga y la manda a la cola (una por cada base configurada).
     */
    public function confirmar(Request $request)
    {
        $request->validate([
            'lote_id' => ['required', 'string'],
            'total_registros' => ['required', 'integer', 'min:0'],
            'modo' => ['nullable', 'string', 'in:subcartera,total'],
        ]);

        $loteId = $request->input('lote_id');
        $totalRegistros = (int) $request->input('total_registros');
        $modo = $request->input('modo', 'subcartera');

        $rutaRelativa = "rac/temp/{$loteId}.txt";

        if (!Storage::exists($rutaRelativa)) {
            return response()->json([
                'ok' => false,
                'error' => 'El archivo temporal ya no existe. Vuelve a subirlo.',
            ], 404);
        }

        // Solo una carga RAC a la vez (sin avance en N minutos = detenida).
        $enCurso = CargaHistorial::where('cartera', 'rac')
            ->where('terminado', false)
            ->where('lote_id', '!=', $loteId)
            ->where('updated_at', '>=', now()->subMinutes(CargaGeneralTablas::minutosSinAvance()))
            ->latest('updated_at')
            ->first();

        if ($enCurso) {
            return response()->json([
                'ok' => false,
                'error' => 'Ya hay una carga de RAC en curso (iniciada ' .
                    $enCurso->created_at?->diffForHumans() .
                    '). Espera a que termine o cancélala desde Procesos.',
            ], 409);
        }

        $conexiones = CargaRacTablas::conexiones();

        foreach ($conexiones as $conexion) {
            $falla = CargaGeneralTablas::probar($conexion);

            if ($falla !== null) {
                return response()->json(['ok' => false, 'error' => $falla], 422);
            }
        }

        $bloquesTotales = $totalRegistros > 0 ? (int) ceil($totalRegistros / 2200) : 0;

        Cache::put("carga_general_progreso_{$loteId}", [
            'estado' => 'en_cola',
            'mensaje' => 'La carga fue confirmada y está esperando procesamiento.',
            'modo_carga' => $modo,
            'procesados' => 0,
            'total' => $totalRegistros,
            'insertados' => 0,
            'actualizados' => 0,
            'existentes' => 0,
            'sin_cambios' => 0,
            'bloque_actual' => 0,
            'bloques_totales' => $bloquesTotales,
            'terminado' => false,
            'error' => null,
        ], now()->addHours(4));

        $historial = fn (string $lote, string $mensaje) => CargaHistorial::updateOrCreate(
            ['lote_id' => $lote],
            [
                'cartera' => 'rac',
                'modo' => $modo,
                'estado' => 'en_cola',
                'mensaje' => $mensaje,
                'procesados' => 0,
                'insertados' => 0,
                'total' => $totalRegistros,
                'terminado' => false,
                'error' => null,
                'usuario_id' => auth()->id(),
            ]
        );

        $historial($loteId, 'La carga fue confirmada y está esperando procesamiento.');

        // Cada base adicional recibe su propia carga (lote y copia del archivo propios).
        $lotes = [$loteId => $conexiones[0]];

        foreach (array_slice($conexiones, 1) as $conexion) {
            $loteExtra = (string) Str::uuid();

            Storage::copy($rutaRelativa, "rac/temp/{$loteExtra}.txt");

            $historial(
                $loteExtra,
                'Carga en la base ' . CargaGeneralTablas::etiquetaConexion($conexion) . ' esperando procesamiento.'
            );

            $lotes[$loteExtra] = $conexion;
        }

        foreach ($lotes as $lote => $conexion) {
            ProcesarCargaRacJob::dispatch(
                $lote,
                Storage::path("rac/temp/{$lote}.txt"),
                $modo,
                auth()->id(),
                $conexion
            );
        }

        return response()->json([
            'ok' => true,
            'lote_id' => $loteId,
            'modo' => $modo,
            'mensaje' => 'Carga enviada al procesamiento.',
        ]);
    }

    public function estado(string $id)
    {
        $progreso = Cache::get("carga_general_progreso_{$id}");

        if (!$progreso) {
            return response()->json([
                'ok' => false,
                'error' => 'No hay progreso registrado para ese lote.',
            ], 404);
        }

        return response()->json(['ok' => true] + $progreso);
    }
}
