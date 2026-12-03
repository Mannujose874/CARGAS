<?php

namespace App\Services;

use RuntimeException;

class GeneralTxtReader
{
    private const COLUMNAS_ESPERADAS = 26;

    /**
     * Lee el archivo TXT completo.
     */
    public function leerFilas(string $ruta): \Generator
    {
        $handle = fopen($ruta, 'r');

        if ($handle === false) {
            throw new RuntimeException(
                "No se pudo abrir el archivo."
            );
        }

        $encabezado = fgets($handle);

        if ($encabezado === false) {
            fclose($handle);

            throw new RuntimeException(
                "El archivo está vacío."
            );
        }

        $columnas = str_getcsv(
            rtrim($encabezado, "\r\n"),
            "\t"
        );

        if (count($columnas) !== self::COLUMNAS_ESPERADAS) {
            fclose($handle);

            throw new RuntimeException(
                "El encabezado no tiene 26 columnas."
            );
        }

        $numeroLinea = 1;

        while (($linea = fgets($handle)) !== false) {

            $numeroLinea++;

            $linea = rtrim($linea, "\r\n");

            if (trim($linea) === '') {
                continue;
            }

            $datos = str_getcsv($linea, "\t");

            yield [
                'linea' => $numeroLinea,
                'datos' => $datos,
            ];
        }

        fclose($handle);
    }


    /**
     * Cuenta las subcarteras de manera optimizada.
     *
     * No procesa las 26 columnas completas.
     * Solamente obtiene la columna indicada.
     */
    public function contarColumna(
        string $ruta,
        int $indiceColumna
    ): array {

        $handle = fopen($ruta, 'r');

        if ($handle === false) {
            throw new RuntimeException(
                "No se pudo abrir el archivo."
            );
        }

        // Encabezado
        $encabezado = fgets($handle);

        if ($encabezado === false) {
            fclose($handle);

            throw new RuntimeException(
                "El archivo está vacío."
            );
        }

        $columnas = explode(
            "\t",
            rtrim($encabezado, "\r\n")
        );

        if (count($columnas) !== self::COLUMNAS_ESPERADAS) {
            fclose($handle);

            throw new RuntimeException(
                "El encabezado no tiene 26 columnas."
            );
        }

        $conteos = [];

        while (($linea = fgets($handle)) !== false) {

            $linea = rtrim($linea, "\r\n");

            if ($linea === '') {
                continue;
            }

            /*
             * Mucho más rápido que str_getcsv()
             * para este caso porque solamente
             * necesitamos separar por TAB.
             */
            $datos = explode("\t", $linea);

            $valor = trim($datos[$indiceColumna] ?? '');

            if ($valor === '') {
                $valor = 'SIN_SUBCARTERA';
            }

            if (!isset($conteos[$valor])) {
                $conteos[$valor] = 0;
            }

            $conteos[$valor]++;
        }

        fclose($handle);

        arsort($conteos);

        return $conteos;
    }
}