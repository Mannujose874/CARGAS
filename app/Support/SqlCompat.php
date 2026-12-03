<?php

namespace App\Support;

use Illuminate\Database\Connection;

/**
 * SQL que cambia entre MySQL (hosting / XAMPP) y PostgreSQL (Supabase).
 * Así el mismo código funciona con cualquiera de las dos bases.
 */
class SqlCompat
{
    public static function esPg(Connection $db): bool
    {
        return $db->getDriverName() === 'pgsql';
    }

    /** Nombre de tabla con las comillas correctas (`x` en MySQL, "x" en Postgres). */
    public static function tabla(Connection $db, string $nombre): string
    {
        return $db->getQueryGrammar()->wrapTable($nombre);
    }

    /** Nombre de columna con las comillas correctas. */
    public static function columna(Connection $db, string $nombre): string
    {
        return $db->getQueryGrammar()->wrap($nombre);
    }

    public static function borrarSiExiste(Connection $db, string $tabla): void
    {
        $db->statement('DROP TABLE IF EXISTS ' . self::tabla($db, $tabla));
    }

    /** Crea una tabla vacía con la misma estructura que otra. */
    public static function crearComo(Connection $db, string $nueva, string $base): void
    {
        $n = self::tabla($db, $nueva);
        $b = self::tabla($db, $base);

        $db->statement(self::esPg($db)
            ? "CREATE TABLE {$n} (LIKE {$b} INCLUDING ALL)"
            : "CREATE TABLE {$n} LIKE {$b}");
    }

    /**
     * Renombra varias tablas de golpe, en el orden dado.
     * MySQL: un solo RENAME TABLE. Postgres: una transacción (el CRM tampoco
     * ve la tabla a medias, porque en Postgres el DDL es transaccional).
     *
     * @param array<int, array{0:string,1:string}> $pares [[de, a], ...]
     */
    public static function renombrar(Connection $db, array $pares): void
    {
        if (!self::esPg($db)) {
            $partes = array_map(
                fn ($p) => self::tabla($db, $p[0]) . ' TO ' . self::tabla($db, $p[1]),
                $pares
            );
            $db->statement('RENAME TABLE ' . implode(', ', $partes));
            return;
        }

        $db->transaction(function () use ($db, $pares) {
            foreach ($pares as [$de, $a]) {
                $db->statement('ALTER TABLE ' . self::tabla($db, $de) . ' RENAME TO ' . self::columna($db, $a));
            }
        });
    }

    /** Fecha en que se creó una tabla (solo MySQL la guarda; en Postgres devuelve null). */
    public static function fechaCreacion(Connection $db, string $tabla): ?string
    {
        if (self::esPg($db)) {
            return null;
        }

        $fila = $db->selectOne(
            'SELECT CREATE_TIME AS creada FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            [$tabla]
        );

        return $fila->creada ?? null;
    }

    /** Largo máximo de cada columna de texto: ['columna' => largo]. */
    public static function largosColumnas(Connection $db, string $tabla): array
    {
        $esquema = self::esPg($db) ? 'current_schema()' : 'DATABASE()';

        $filas = $db->select(
            "SELECT column_name AS columna, character_maximum_length AS largo
             FROM information_schema.columns
             WHERE table_schema = {$esquema} AND table_name = ?
               AND character_maximum_length IS NOT NULL",
            [$tabla]
        );

        $largos = [];
        foreach ($filas as $fila) {
            $largos[$fila->columna] = (int) $fila->largo;
        }
        return $largos;
    }

    /** "LIKE" que no distingue mayúsculas en ninguna de las dos bases. */
    public static function like(Connection $db): string
    {
        return self::esPg($db) ? 'ILIKE' : 'LIKE';
    }

    /** Expresión SQL: fecha (parámetro ?) + 1 día. */
    public static function masUnDia(Connection $db): string
    {
        return self::esPg($db) ? "(CAST(? AS date) + INTERVAL '1 day')" : 'DATE_ADD(?, INTERVAL 1 DAY)';
    }

    /** Expresión SQL: segundos entre dos fechas. */
    public static function segundosEntre(Connection $db, string $desde, string $hasta): string
    {
        return self::esPg($db)
            ? "CAST(EXTRACT(EPOCH FROM ({$hasta} - {$desde})) AS integer)"
            : "TIMESTAMPDIFF(SECOND, {$desde}, {$hasta})";
    }
}
