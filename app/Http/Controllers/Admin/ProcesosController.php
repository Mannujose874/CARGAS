<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CargaHistorial;
use App\Services\CargaGeneralTablas;
use App\Services\CargaRacTablas;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class ProcesosController extends Controller
{
    /**
     * Muestra:
     * - Cargas en curso / recientes (tabla cargas_historial)
     * - Jobs pendientes en cola (tabla jobs)
     * - Jobs fallidos (tabla failed_jobs)
     * - Versión anterior de la cartera (respaldo) para restaurar
     */
    public function index()
    {
        $cargasRecientes = CargaHistorial::with('usuario')
            ->orderByDesc('updated_at')
            ->limit(20)
            ->get();

        $jobsPendientes = Schema::hasTable('jobs')
            ? DB::table('jobs')->count()
            : 0;

        $jobsFallidos = Schema::hasTable('failed_jobs')
            ? DB::table('failed_jobs')
                ->orderByDesc('failed_at')
                ->limit(20)
                ->get()
            : collect();

        return view('admin.procesos.index', [
            'cargasRecientes' => $cargasRecientes,
            'jobsPendientes' => $jobsPendientes,
            'jobsFallidos' => $jobsFallidos,
            'respaldo' => CargaGeneralTablas::infoRespaldo(),
            'respaldoRac' => CargaRacTablas::infoRespaldo(),
            'tablaRac' => CargaRacTablas::tabla(),
            'conexionesRac' => array_map(
                fn ($c) => CargaGeneralTablas::etiquetaConexion($c),
                CargaRacTablas::conexiones()
            ),
            'tablaDestino' => CargaGeneralTablas::tabla(),
            'esProduccion' => CargaGeneralTablas::esProduccion(),
            'hayCargaEnCurso' => $this->hayCargaEnCurso(),
        ]);
    }

    /**
     * Reintenta un job fallido específico (por su uuid).
     */
    public function reintentar(string $uuid)
    {
        Artisan::call('queue:retry', [
            'id' => [$uuid],
        ]);

        return back()->with(
            'status',
            'Se envió el job a reintentar.'
        );
    }

    /**
     * Borra un job fallido de la tabla (sin reintentarlo).
     */
    public function olvidar(string $uuid)
    {
        Artisan::call('queue:forget', [
            'id' => $uuid,
        ]);

        return back()->with(
            'status',
            'Se eliminó el job fallido.'
        );
    }

    /**
     * Cancela una carga en cola o en curso.
     *
     * - Si el worker aún no la toma, se quita de la cola.
     * - Si ya está corriendo, el Job lo detecta en el siguiente bloque
     *   y se detiene (en modo reemplazar la cartera real no se toca).
     */
    public function cancelar(string $lote)
    {
        $carga = CargaHistorial::where('lote_id', $lote)->firstOrFail();

        if ($carga->terminado) {
            return back()->with('status', 'Esa carga ya había terminado.');
        }

        Cache::put("carga_general_cancelar_{$lote}", true, now()->addHours(4));

        if (Schema::hasTable('jobs')) {
            DB::table('jobs')
                ->whereNull('reserved_at')
                ->where('payload', 'like', '%' . $lote . '%')
                ->delete();
        }

        $nombre = auth()->user()->name ?? 'un usuario';

        $carga->update([
            'estado' => 'cancelada',
            'terminado' => true,
            'mensaje' => "Carga cancelada por {$nombre}.",
            'error' => "Cancelada por {$nombre}.",
        ]);

        $clave = "carga_general_progreso_{$lote}";

        Cache::put($clave, array_merge(Cache::get($clave, []), [
            'estado' => 'error',
            'terminado' => true,
            'mensaje' => 'Carga cancelada.',
            'error' => "Cancelada por {$nombre}.",
        ]), now()->addHours(4));

        Log::warning("Carga GENERAL {$lote} cancelada por {$nombre}.");

        return back()->with('status', 'La carga fue cancelada.');
    }

    /**
     * Restaura la versión anterior de la cartera GENERAL.
     * Intercambia la cartera actual con el respaldo (se puede repetir
     * para deshacer).
     */
    public function restaurar()
    {
        if ($this->hayCargaEnCurso()) {
            return back()->with(
                'error',
                'Hay una carga en curso. Espera a que termine o cancélala antes de restaurar.'
            );
        }

        try {

            $restauradas = CargaGeneralTablas::restaurarTodas();

        } catch (Throwable $e) {

            Log::error('No se pudo restaurar la cartera GENERAL: ' . $e->getMessage());

            return back()->with('error', 'No se pudo restaurar: ' . $e->getMessage());
        }

        $nombre = auth()->user()->name ?? 'un usuario';

        Log::warning("Cartera GENERAL restaurada a la versión anterior por {$nombre}.");

        return back()->with(
            'status',
            'Se restauró la versión anterior de la cartera en: ' .
            implode(' y ', array_map(
                fn ($c) => CargaGeneralTablas::etiquetaConexion($c),
                $restauradas
            )) .
            '. La versión que estaba activa quedó guardada como respaldo.'
        );
    }

    /**
     * Restaura la versión anterior de la cartera RAC (en todas las bases
     * configuradas que tengan respaldo).
     */
    public function restaurarRac()
    {
        if ($this->hayCargaEnCurso()) {
            return back()->with(
                'error',
                'Hay una carga en curso. Espera a que termine o cancélala antes de restaurar.'
            );
        }

        try {

            $restauradas = CargaRacTablas::restaurarTodas();

        } catch (Throwable $e) {

            Log::error('No se pudo restaurar la cartera RAC: ' . $e->getMessage());

            return back()->with('error', 'No se pudo restaurar RAC: ' . $e->getMessage());
        }

        $nombre = auth()->user()->name ?? 'un usuario';

        Log::warning("Cartera RAC restaurada a la versión anterior por {$nombre}.");

        return back()->with(
            'status',
            'Se restauró la versión anterior de RAC en: ' .
            implode(' y ', array_map(
                fn ($c) => CargaGeneralTablas::etiquetaConexion($c),
                $restauradas
            )) .
            '. La versión que estaba activa quedó guardada como respaldo.'
        );
    }

    /**
     * Sanitiza la tabla de una cartera con el procedimiento almacenado
     * SanitizarTabla('general' | 'rac' | 'bbva').
     *
     * Equivale a correr:
     *   SET SQL_SAFE_UPDATES = 0;
     *   CALL SanitizarTabla('<cartera>');
     * en cada base donde se cargó esa cartera.
     */
    public function sanitizar(string $cartera)
    {
        if (!in_array($cartera, ['general', 'rac', 'bbva'], true)) {
            abort(404);
        }

        if ($this->hayCargaEnCurso()) {
            return back()->with(
                'error',
                'Hay una carga en curso. Espera a que termine antes de sanitizar.'
            );
        }

        $conexiones = match ($cartera) {
            'general' => CargaGeneralTablas::conexiones(),
            'rac' => CargaRacTablas::conexiones(),
            default => [CargaGeneralTablas::nombreConexion()],
        };

        @set_time_limit(0);
        @ignore_user_abort(true);

        $nombre = auth()->user()->name ?? 'un usuario';
        $ok = [];
        $fallos = [];

        foreach ($conexiones as $conexion) {
            $etiqueta = CargaGeneralTablas::etiquetaConexion($conexion);

            try {
                $db = DB::connection($conexion);

                // Misma conexión para las dos sentencias (es una variable de sesión).
                $db->unprepared('SET SQL_SAFE_UPDATES = 0');
                $db->unprepared("CALL SanitizarTabla('{$cartera}')");

                $ok[] = $etiqueta;
            } catch (Throwable $e) {
                Log::error("Sanitizar {$cartera} en {$etiqueta}: " . $e->getMessage());
                $fallos[] = $etiqueta . ': ' . Str::limit($e->getMessage(), 220);
            }
        }

        $mensaje = $ok
            ? 'Sanitizada en: ' . implode(' y ', $ok) . '.'
            : 'No se pudo sanitizar.';

        if ($fallos) {
            $mensaje .= ' Con error en ' . implode(' | ', $fallos);
        }

        try {
            CargaHistorial::create([
                'lote_id' => (string) Str::uuid(),
                'cartera' => $cartera,
                'modo' => 'sanitizar',
                'estado' => $fallos ? 'error' : 'completado',
                'mensaje' => Str::limit($mensaje, 250),
                'procesados' => 0,
                'insertados' => 0,
                'total' => 0,
                'terminado' => true,
                'error' => $fallos ? Str::limit(implode(' | ', $fallos), 500) : null,
                'usuario_id' => auth()->id(),
            ]);
        } catch (Throwable $e) {
            Log::warning('No se pudo guardar el historial de sanitización: ' . $e->getMessage());
        }

        Log::warning("Sanitización de " . strtoupper($cartera) . " ejecutada por {$nombre}. {$mensaje}");

        return back()->with($fallos ? 'error' : 'status', $mensaje);
    }

    /**
     * Hay una carga GENERAL activa (no terminada y con avance reciente)?
     */
    private function hayCargaEnCurso(): bool
    {
        return CargaHistorial::where('terminado', false)
            ->where(
                'updated_at',
                '>=',
                now()->subMinutes(CargaGeneralTablas::minutosSinAvance())
            )
            ->exists();
    }
}
