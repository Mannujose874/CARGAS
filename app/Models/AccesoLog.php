<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AccesoLog extends Model
{
    protected $table = 'accesos_log';
    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /**
     * Guarda un evento de acceso. Nunca debe romper el login si falla.
     */
    public static function registrar(string $evento, ?string $email, ?int $userId = null): void
    {
        try {
            $request = request();

            static::create([
                'user_id' => $userId,
                'email' => $email ? mb_substr($email, 0, 191) : null,
                'evento' => $evento,
                'ip' => $request?->ip(),
                'navegador' => mb_substr((string) $request?->userAgent(), 0, 255),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public static function etiquetas(): array
    {
        return [
            'login_ok' => 'Entró',
            'login_fallido' => 'Contraseña incorrecta',
            'bloqueado' => 'Bloqueado por intentos',
            'desactivado' => 'Usuario desactivado',
            'logout' => 'Cerró sesión',
        ];
    }
}
