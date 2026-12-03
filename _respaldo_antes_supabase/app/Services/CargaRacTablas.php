<?php

namespace App\Services;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * Nombres y operaciones sobre la tabla de la cartera RAC
 * y su respaldo (la versión anterior a la última carga "reemplazar").
 *
 * La configuración sale de config/cargas.php (.env: CARGA_RAC_TABLA y
 * CARGA_RAC_CONEXIONES). Por defecto carga solo en la base LOCAL.
 */
class CargaRacTablas
{
    public static function tabla(): string
    {
        return (string) config('cargas.rac.tabla', 'subcreditos_rac');
    }

    public static function respaldo(): string
    {
        return self::tabla() . '_respaldo';
    }

    public static function nueva(): string
    {
        return self::tabla() . '_nueva';
    }

    public static function esProduccion(): bool
    {
        return self::tabla() === 'subcreditos_rac';
    }

    /**
     * @return string[]
     */
    public static function conexiones(): array
    {
        $lista = (array) config('cargas.rac.conexiones', []);

        $validas = array_values(array_unique(array_filter(
            $lista,
            fn ($n) => $n && config('database.connections.' . $n)
        )));

        return $validas ?: [(string) config('database.default')];
    }

    public static function nombreConexion(): string
    {
        return self::conexiones()[0];
    }

    public static function db(?string $conexion = null): Connection
    {
        return DB::connection($conexion ?: self::nombreConexion());
    }

    public static function registrosActuales(?string $conexion = null): ?int
    {
        try {
            return self::db($conexion)->table(self::tabla())->count();
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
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
     * Restaura en TODAS las bases que tengan respaldo.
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
            throw new RuntimeException('No hay una versión anterior de RAC guardada para restaurar.');
        }

        return $hechas;
    }

    /**
     * Intercambia la cartera actual con el respaldo en un solo paso.
     * Se puede repetir para deshacer.
     */
    public static function restaurar(?string $conexion = null): void
    {
        $conexion = $conexion ?: self::nombreConexion();

        if (self::infoRespaldo($conexion) === null) {
            throw new RuntimeException('No hay una versión anterior de RAC guardada para restaurar.');
        }

        $tabla = self::tabla();
        $respaldo = self::respaldo();
        $temporal = $tabla . '_intercambio';

        self::db($conexion)->statement("DROP TABLE IF EXISTS `{$temporal}`");

        self::db($conexion)->statement(
            "RENAME TABLE `{$tabla}` TO `{$temporal}`, " .
            "`{$respaldo}` TO `{$tabla}`, " .
            "`{$temporal}` TO `{$respaldo}`"
        );
    }
}
