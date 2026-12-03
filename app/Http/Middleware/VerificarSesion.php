<?php

namespace App\Http\Middleware;

use App\Models\AccesoLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Se ejecuta en cada petición de un usuario con sesión:
 *  - lo saca si lo desactivaron o si su rol no es válido.
 */
class VerificarSesion
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if (!$usuario) {
            return $next($request);
        }

        $rolValido = in_array($usuario->role, ['admin', 'sistemas', 'gestor'], true);

        if (!$usuario->activo || !$rolValido) {
            if (!$usuario->activo) {
                AccesoLog::registrar('desactivado', $usuario->email, $usuario->id);
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $mensaje = !$usuario->activo
                ? 'Tu usuario se encuentra desactivado.'
                : 'Tu usuario no tiene un rol válido.';

            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'error' => $mensaje, 'sesion' => 'cerrada'], 401);
            }

            return redirect()->route('login')->withErrors(['email' => $mensaje]);
        }

        return $next($request);
    }
}
