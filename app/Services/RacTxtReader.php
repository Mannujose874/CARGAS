<?php

namespace App\Services;

use RuntimeException;

/**
 * Lector del TXT de RAC (23 columnas separadas por tabulador, con encabezado).
 */
class RacTxtReader
{
    public const COLUMNAS = [
        'num_cre', 'num_sub', 'nom_deu', 'prod_deu', 'num_cont',
        'fech_ini_cont', 'fech_fin_cont', 'num_cont_paq', 'cant_prod',
        'desc_prod', 'ren_tot', 'of_epo', 'of_val_rem', 'dias', 'region',
        'tienda', 'dir_calle', 'dir_col', 'dir_mun', 'dir_est', 'agen_asig',
        'fech_asig', 'fech_carg',
    ];

    /**
     * @return \Generator<int, array{linea:int, datos:array}>
     */
    public function leerFilas(string $ruta): \Generator
    {
        $handle = fopen($ruta, 'r');

        if ($handle === false) {
            throw new RuntimeException('No se pudo abrir el archivo.');
        }

        $encabezado = fgets($handle);

        if ($encabezado === false) {
            fclose($handle);
            throw new RuntimeException('El archivo está vacío.');
        }

        // Quita el BOM de UTF-8 si el archivo lo trae.
        $encabezado = preg_replace('/^\xEF\xBB\xBF/', '', $encabezado);

        $columnas = array_map(
            fn ($c) => strtolower(trim($c)),
            str_getcsv(rtrim($encabezado, "\r\n"), "\t")
        );

        if (count($columnas) !== count(self::COLUMNAS)) {
            fclose($handle);
            throw new RuntimeException(
                'El encabezado debe tener ' . count(self::COLUMNAS) .
                ' columnas y trae ' . count($columnas) .
                '. ¿Es el archivo de RAC?'
            );
        }

        if ($columnas !== self::COLUMNAS) {
            fclose($handle);
            throw new RuntimeException(
                'Las columnas del encabezado no coinciden con RAC. ' .
                'Se esperaba: ' . implode(', ', self::COLUMNAS) . '.'
            );
        }

        $numeroLinea = 1;

        while (($linea = fgets($handle)) !== false) {
            $numeroLinea++;

            $linea = rtrim($linea, "\r\n");

            if (trim($linea) === '') {
                continue;
            }

            yield [
                'linea' => $numeroLinea,
                'datos' => str_getcsv($linea, "\t"),
            ];
        }

        fclose($handle);
    }
}
