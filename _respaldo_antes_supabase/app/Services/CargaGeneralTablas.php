<?php

namespace App\Services;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * Nombres y operaciones sobre la tabla de la cartera GENERAL
 * y su respaldo (la versión anterior a la última carga "reemplazar").
 */
class CargaGeneralTablas
{
    public static function tabla(): string
    {
        return (string) config('cargas.general.tabla', 'subcreditos_general');
    }

    public static function respaldo(): string
    {
        return self::tabla() . '_respaldo';
    }

    public static function nueva(): string
    {
        return self::tabla() . '_nueva';
    }

    public static function minutosSinAvance(): int
    {
        return (int) config('cargas.general.minutos_sin_avance', 30);
    }

    /**
     * Es la tabla real de producción (no una copia de pruebas)?
     */
    public static function esProduccion(): bool
    {
        return self::tabla() === 'subcreditos_general';
    }

    /**
     * Conexiones donde se aplica cada carga (la primera es la principal).
     * Se ignoran nombres que no existan en config/database.php.
     *
     * @return string[]
     */
    public static function conexiones(): array
    {
        $lista = (array) config('cargas.general.conexiones', []);

        $validas = array_values(array_unique(array_filter(
            $lista,
            fn ($n) => $n && config('database.connections.' . $n)
        )));

        return $validas ?: [(string) config('database.default')];
    }

    /** Conexión principal (la que se muestra y se compara). */
    public static function nombreConexion(): string
    {
        return self::conexiones()[0];
    }

    public static function etiquetaConexion(string $nombre): string
    {
        return match ($nombre) {
            'hosting' => 'nube',
            'local' => 'local',
            default => $nombre,
        };
    }

    /**
     * Devuelve null si se puede conectar, o el motivo si no.
     */
    public static function probar(string $nombre): ?string
    {
        try {
            DB::connection($nombre)->getPdo();

            return null;
        } catch (Throwable $e) {
            return 'No se pudo conectar a la base ' . self::etiquetaConexion($nombre) . ': ' . $e->getMessage();
        }
    }

    public static function db(?string $conexion = null): Connection
    {
        return DB::connection($conexion ?: self::nombreConexion());
    }

    /**
     * Registros actuales de la tabla (o null si no se puede consultar).
     */
    public static function registrosActuales(?string $conexion = null): ?int
    {
        try {
            return self::db($conexion)->table(self::tabla())->count();
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Datos de la versión anterior guardada, o null si no hay respaldo.
     *
     * @return array{tabla:string, registros:int, cargada:?string}|null
     */
    public static function infoRespaldo(?string $conexion = null): ?array
    {
        try {
            $conexion = $conexion ?: self::nombreConexion();

            if (!Schema::connection($conexion)->hasTable(self::respaldo())) {
                return null;
            }

            $registros = self::db($conexion)->table(self::respaldo())->count();

            $fila = self::db($conexion)->selectOne(
                'SELECT CREATE_TIME AS creada FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                [self::respaldo()]
            );

            return [
                'tabla' => self::respaldo(),
                'registros' => $registros,
                'cargada' => $fila->creada ?? null,
            ];
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Restaura en TODAS las bases que tengan respaldo (para que queden
     * iguales). Devuelve los nombres de las conexiones restauradas.
     *
     * @return string[]
     */
    public static function restaurarTodas(): array
    {
        $hechas = [];

        foreach (self::conexiones() as $conexion) {
            if (self::infoRespaldo($conexion) !== null) {
                self::restaurar($conexion);
                $hechas[] = $conexion;
            }
        }

        if (!$hechas) {
            throw new RuntimeException('No hay una versión anterior guardada para restaurar.');
        }

        return $hechas;
    }

    /**
     * Intercambia la cartera actual con el respaldo, en un solo paso.
     * Se puede repetir para deshacer.
     */
    public static function restaurar(?string $conexion = null): void
    {
        $conexion = $conexion ?: self::nombreConexion();

        if (self::infoRespaldo($conexion) === null) {
            throw new RuntimeException('No hay una versión anterior guardada para restaurar.');
        }

        $tabla = self::tabla();
        $respaldo = self::respaldo();
        $temporal = $tabla . '_intercambio';

        self::db($conexion)->statement("DROP TABLE IF EXISTS `{$temporal}`");

        // Un solo RENAME: el CRM nunca ve la tabla vacía ni a medias.
        self::db($conexion)->statement(
            "RENAME TABLE `{$tabla}` TO `{$temporal}`, " .
            "`{$respaldo}` TO `{$tabla}`, " .
            "`{$temporal}` TO `{$respaldo}`"
        );
    }
}
