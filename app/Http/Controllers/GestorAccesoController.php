<?php

namespace App\Http\Controllers;

use App\Models\GestorAcceso;
use App\Models\User;
use App\Support\Carteras;
use Illuminate\Http\Request;

class GestorAccesoController extends Controller
{
    public function index()
    {
        $gestores = User::where('role', 'gestor')->orderBy('name')->get();
        $accesos = GestorAcceso::all()->groupBy('user_id');

        return view('crm.accesos.index', compact('gestores', 'accesos'));
    }

    public function edit(User $gestor, string $cartera)
    {
        $acceso = GestorAcceso::firstOrNew([
            'user_id' => $gestor->id,
            'cartera' => $cartera,
        ]);

        return view('crm.accesos.edit', [
            'gestor' => $gestor,
            'cartera' => $cartera,
            'nombreCartera' => Carteras::nombre($cartera),
            'columnasDisponibles' => Carteras::columnasDisponibles($cartera),
            'columnasSeleccionadas' => $acceso->columnas_visibles ?? [],
            'activo' => $acceso->activo ?? true,
        ]);
    }

    public function update(Request $request, User $gestor, string $cartera)
    {
        $data = $request->validate([
            'columnas' => ['array'],
            'columnas.*' => ['string'],
            'activo' => ['nullable', 'boolean'],
        ]);

        GestorAcceso::updateOrCreate(
            ['user_id' => $gestor->id, 'cartera' => $cartera],
            [
                'columnas_visibles' => $data['columnas'] ?? [],
                'activo' => $request->boolean('activo'),
            ]
        );

        return redirect()
            ->route('crm.accesos.index')
            ->with('ok', 'Permisos actualizados.');
    }
}