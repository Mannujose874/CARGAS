<?php

namespace App\Http\Controllers;

use App\Models\AccesoLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Página de inicio según el rol del usuario.
     */
    public static function inicio($usuario): string
    {
        return match ($usuario?->role) {
            'admin' => route('admin.dashboard'),
            'sistemas' => route('sistemas.dashboard'),
            'gestor' => route('crm.index', 'general'),
            default => route('login'),
        };
    }

    /**
     * Mostrar formulario de login
     */
    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * Procesar login
     */
    public function login(Request $request)
    {
        $credenciales = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ], [
            'email.required' => 'El correo es obligatorio.',
            'email.email' => 'Ingresa un correo válido.',
            'password.required' => 'La contraseña es obligatoria.',
        ]);

        /*
         * Límite de intentos: 5 por minuto por correo + IP.
         */
        $llave = Str::lower($credenciales['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($llave, 5)) {
            $segundos = RateLimiter::availableIn($llave);

            AccesoLog::registrar('bloqueado', $credenciales['email']);

            throw ValidationException::withMessages([
                'email' => "Demasiados intentos. Espera {$segundos} segundos e inténtalo de nuevo.",
            ]);
        }

        /*
         * Intentar iniciar sesión.
         * No se usa "mantener sesión iniciada": la sesión debe caducar por inactividad.
         */
        if (!Auth::attempt($credenciales)) {

            RateLimiter::hit($llave, 60);

            AccesoLog::registrar('login_fallido', $credenciales['email']);

            return back()
                ->withErrors([
                    'email' => 'Las credenciales no son correctas.',
                ])
                ->withInput(
                    $request->only('email')
                );
        }

        /*
         * Regenerar la sesión después del login.
         * Esto evita session fixation.
         */
        $request->session()->regenerate();

        RateLimiter::clear($llave);

        $usuario = Auth::user();

        /*
         * Verificar si el usuario está activo.
         */
        if (!$usuario->activo) {

            AccesoLog::registrar('desactivado', $usuario->email, $usuario->id);

            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Tu usuario se encuentra desactivado.',
                ])
                ->withInput(
                    $request->only('email')
                );
        }

        /*
         * Si el rol no es válido, cerrar completamente la sesión.
         */
        if (!in_array($usuario->role, ['admin', 'sistemas', 'gestor'], true)) {

            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Tu usuario no tiene un rol válido.',
                ]);
        }

        AccesoLog::registrar('login_ok', $usuario->email, $usuario->id);

        /*
         * Aviso si entró con una contraseña inicial conocida.
         * Las contraseñas las cambia sistemas/admin desde Usuarios.
         */
        if (in_array($credenciales['password'], ['Admin12345', 'Sistemas12345'], true)) {
            $request->session()->put('cambiar_password', true);
        }

        return redirect()->to(self::inicio($usuario));
    }

    /**
     * Cerrar sesión
     */
    public function logout(Request $request)
    {
        $usuario = $request->user();

        if ($usuario) {
            AccesoLog::registrar('logout', $usuario->email, $usuario->id);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login');
    }
}
