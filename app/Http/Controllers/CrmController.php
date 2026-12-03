<?php
namespace App\Http\Controllers;

use App\Models\GestorAcceso;
use App\Models\Comentario;
use App\Support\Carteras;
use Illuminate\Http\Request;

class CrmController extends Controller
{
    public function index(Request $request, string $cartera)
    {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Sin acceso a esta cartera
        |--------------------------------------------------------------------------
        |
        | Antes se hacía abort(403, ...), lo que mostraba la pantalla
        | en blanco por defecto de Laravel.
        |
        | Ahora, como esta ruta es una navegación normal de página
        | (no AJAX), regresamos a la página anterior con un mensaje
        | flash para que se vea mejor.
        |
        */

        if (!$this->tieneAcceso($user, $cartera)) {

            return redirect()
                ->back()
                ->with('error', 'No tienes acceso a la cartera ' . strtoupper($cartera) . '.');
        }

        $columnas = $this->columnasPermitidas($user, $cartera);

        return view('crm.index', [
            'cartera' => $cartera,
            'nombreCartera' => Carteras::nombre($cartera),
            'columnas' => $columnas,
            'categorias' => Carteras::categorias($cartera),
            'etiquetas' => Carteras::etiquetas($cartera),
        ]);
    }

    /**
     * Búsqueda AJAX: por subcrédito (exacto) o por nombre (lista de coincidencias).
     */
    public function buscar(Request $request, string $cartera)
    {
        $user = $request->user();
        $columnas = $this->columnasPermitidas($user, $cartera);
        $modeloClase = Carteras::modelo($cartera);

        $tipo = $request->input('tipo');
        $valor = trim((string) $request->input('valor'));

        if ($valor === '') {
            return response()->json(['ok' => false, 'error' => 'Escribe un valor de búsqueda.'], 422);
        }

        if ($tipo === 'CS') {
            $registro = $modeloClase::select(array_merge(['num_sub'], $columnas))
                ->where('num_sub', $valor)
                ->first();

            if (!$registro) {
                return response()->json(['ok' => false, 'error' => 'No se encontró ese subcrédito.'], 404);
            }

            return response()->json(['ok' => true, 'modo' => 'unico', 'num_sub' => $registro->num_sub]);
        }

        if ($tipo === 'CN') {
            if (!in_array('nom_deu', $columnas)) {
                return response()->json(['ok' => false, 'error' => 'No tienes permiso para buscar por nombre.'], 403);
            }

            $columnasListado = array_values(array_intersect(
                ['num_sub', 'prod_deu', 'nom_deu', 'fech_asig', 'agen_asig'],
                array_merge(['num_sub'], $columnas)
            ));

            // En Postgres LIKE distingue mayúsculas; ILIKE no.
            $opLike = (new $modeloClase)->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

            if ($cartera === 'rac') {
                // num_sub se repite (un renglón por producto): una fila por subcrédito.
                $partes = array_map(
                    fn ($c) => $c === 'num_sub' ? 'num_sub' : "MIN({$c}) as {$c}",
                    $columnasListado
                );

                $registros = $modeloClase::selectRaw(implode(', ', $partes))
                    ->where('nom_deu', $opLike, "%{$valor}%")
                    ->groupBy('num_sub')
                    ->limit(25)
                    ->get();
            } else {
                $registros = $modeloClase::select($columnasListado)
                    ->where('nom_deu', $opLike, "%{$valor}%")
                    ->limit(25)
                    ->get();
            }

            return response()->json(['ok' => true, 'modo' => 'lista', 'registros' => $registros]);
        }

        return response()->json(['ok' => false, 'error' => 'Tipo de consulta inválido.'], 422);
    }

    /**
     * Detalle + comentarios de un registro, vía AJAX.
     */
    public function detalle(Request $request, string $cartera, string $id)
    {
        $user = $request->user();
        $columnas = $this->columnasPermitidas($user, $cartera);
        $modeloClase = Carteras::modelo($cartera);

        $registro = $modeloClase::select(array_merge(['num_sub'], $columnas))
            ->where('num_sub', $id)
            ->firstOrFail();

        $comentarios = Comentario::where('cartera', $cartera)
            ->where('registro_id', $id)
            ->with('autor')
            ->latest()
            ->get()
            ->map(fn ($c) => [
                'autor' => $c->autor->name,
                'resultado' => $c->resultado,
                'telefono' => $c->telefono,
                'fecha_promesa' => optional($c->fecha_promesa)->format('d/m/Y'),
                'monto_promesa' => $c->monto_promesa,
                'comentario' => $c->comentario,
                'fecha' => $c->created_at->diffForHumans(),
            ]);

        $respuesta = [
            'ok' => true,
            'registro' => $registro,
            'comentarios' => $comentarios,
        ];

        // RAC: un subcrédito puede tener varios productos (renglones).
        if ($cartera === 'rac') {
            $columnasProducto = array_values(array_intersect(
                Carteras::categorias('rac')['producto']['columnas'],
                $columnas
            ));

            $respuesta['productos'] = $columnasProducto
                ? $modeloClase::select($columnasProducto)->where('num_sub', $id)->get()
                : [];
        }

        return response()->json($respuesta);
    }

    public function comentar(Request $request, string $cartera, string $id)
    {
        $data = $request->validate([
            'comentario' => ['required', 'string', 'min:15', 'max:2000'],
            'resultado' => ['nullable', 'string', 'max:20'],
            'telefono' => ['nullable', 'string', 'max:25'],
            'fecha_promesa' => ['nullable', 'date'],
            'monto_promesa' => ['nullable', 'numeric'],
        ], [
            'comentario.min' => 'El comentario debe tener al menos 15 caracteres.',
        ]);

        $comentario = Comentario::create([
            'user_id' => $request->user()->id,
            'cartera' => $cartera,
            'registro_id' => $id,
            'resultado' => $data['resultado'] ?? null,
            'telefono' => $data['telefono'] ?? null,
            'fecha_promesa' => $data['fecha_promesa'] ?? null,
            'monto_promesa' => $data['monto_promesa'] ?? null,
            'comentario' => $data['comentario'],
        ]);

        return response()->json([
            'ok' => true,
            'comentario' => [
                'autor' => $request->user()->name,
                'resultado' => $comentario->resultado,
                'telefono' => $comentario->telefono,
                'fecha_promesa' => optional($comentario->fecha_promesa)->format('d/m/Y'),
                'monto_promesa' => $comentario->monto_promesa,
                'comentario' => $comentario->comentario,
                'fecha' => $comentario->created_at->diffForHumans(),
            ],
        ]);
    }

    public function guardarTema(Request $request)
    {
        $data = $request->validate(['tema' => ['required', 'in:claro,oscuro']]);
        $request->user()->update(['tema' => $data['tema']]);
        return response()->json(['ok' => true, 'tema' => $data['tema']]);
    }

    /**
     * true/false, sin abortar. Úsalo en rutas de navegación normal (index).
     */
    private function tieneAcceso($user, string $cartera): bool
    {
        if (in_array($user->role, ['admin', 'sistemas'])) {
            return true;
        }

        return GestorAcceso::where('user_id', $user->id)
            ->where('cartera', $cartera)
            ->where('activo', true)
            ->exists();
    }

    /**
     * Igual que antes: aborta con 403 si no hay acceso.
     *
     * Se sigue usando en buscar()/detalle(), que son rutas AJAX:
     * ahí SÍ queremos que truene con 403 (el fetch del front lo cacha
     * en el catch y muestra el error), no que redirija.
     */
    private function columnasPermitidas($user, string $cartera): array
    {
        if (in_array($user->role, ['admin', 'sistemas'])) {
            return Carteras::columnasDisponibles($cartera);
        }

        $acceso = GestorAcceso::where('user_id', $user->id)
            ->where('cartera', $cartera)
            ->where('activo', true)
            ->first();

        if (!$acceso) {
            abort(403, 'No tienes acceso a esta cartera.');
        }

        return $acceso->columnas_visibles;
    }
}