<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccesoLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class SesionesController extends Controller
{
    public function index(Request $request)
    {
        $existe = Schema::hasTable('accesos_log');

        $registros = collect();
        $paginador = null;

        if ($existe) {
            $consulta = AccesoLog::query()->orderByDesc('id');

            if ($buscar = trim((string) $request->query('q'))) {
                $consulta->where(function ($q) use ($buscar) {
                    $q->where('email', 'like', "%{$buscar}%")
                      ->orWhere('ip', 'like', "%{$buscar}%");
                });
            }

            if ($evento = $request->query('evento')) {
                $consulta->where('evento', $evento);
            }

            $paginador = $consulta->paginate(50)->withQueryString();
        }

        return view('admin.sesiones.index', [
            'existe' => $existe,
            'registros' => $paginador,
            'etiquetas' => AccesoLog::etiquetas(),
        ]);
    }
}
