<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CargaHistorial;
use SplFileObject;

class LogsController extends Controller
{
    /**
     * Cuántas líneas finales del laravel.log mostrar.
     */
    private int $lineasLog = 300;

    public function index()
    {
        $historial = CargaHistorial::with('usuario')
            ->orderByDesc('created_at')
            ->paginate(25);

        $logTexto = $this->leerUltimasLineasLog($this->lineasLog);

        return view('admin.logs.index', [
            'historial' => $historial,
            'logTexto' => $logTexto,
        ]);
    }

    /**
     * Lee únicamente las últimas N líneas de storage/logs/laravel.log,
     * sin cargar el archivo completo en memoria.
     */
    private function leerUltimasLineasLog(int $lineas): string
    {
        $ruta = storage_path('logs/laravel.log');

        if (!file_exists($ruta)) {
            return 'No se encontró storage/logs/laravel.log.';
        }

        if (filesize($ruta) === 0) {
            return 'El log está vacío.';
        }

        $archivo = new SplFileObject($ruta, 'r');
        $archivo->seek(PHP_INT_MAX);
        $totalLineas = $archivo->key();

        $inicio = max(0, $totalLineas - $lineas);

        $contenido = [];
        $archivo->seek($inicio);

        while (!$archivo->eof()) {
            $linea = $archivo->current();

            if ($linea !== false) {
                $contenido[] = $linea;
            }

            $archivo->next();
        }

        $texto = implode('', $contenido);

        return $texto !== '' ? $texto : 'El log está vacío.';
    }
}
