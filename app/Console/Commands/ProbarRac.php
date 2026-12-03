<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\GeneralTxtReader;
use App\Services\ParserGeneral;

class ProbarRac extends Command
{
    protected $signature = 'Rac:probar';

    protected $description = 'Realiza un perfilado global del TXT RAC utilizando ParserGeneral';

    public function handle(
        GeneralTxtReader $reader,
        ParserGeneral $parser
    ) {
        $ruta = storage_path(
            'app/imports/subcreditos_rac_01092026.txt'
        );

        $columnas = [
            'num_cre',
            'num_sub',
            'nom_deu',
            'prod_deu',
            'num_cont',
            'fech_ini_cont',
            'fech_fin_cont',
            'num_cont_paq',
            'cant_prod',
            'desc_prod',
            'ren_tot',
            'of_epo',
            'of_val_rem',
            'dias',
            'region',
            'tienda',
            'dir_calle',
            'dir_col',
            'dir_mun',
            'dir_est',
            'agen_asig',
            'fech_asig',
            'fech_carg',
        ];

        /*
         Estadísticas
       */

        $estadisticas = [];

        foreach ($columnas as $indice => $nombre) {

            $estadisticas[$indice] = [
                'nombre' => $nombre,
                'llenos' => 0,
                'null' => 0,
                'vacios' => 0,
                'con_reemplazo' => 0,
                'ejemplos' => [],
                'ejemplos_reemplazo' => [],
            ];
        }

        /*
         Contadores
       */

        $registros = 0;

        $subcarteras = [];

        /*
        Leer archivo
        */

        foreach ($reader->leerFilas($ruta) as $fila) {

            $datos = $fila['datos'];

            $registros++;

            /*
             Subcartera
           */

            $subProducto = isset($datos[4])
                ? $parser->limpiarTexto($datos[4])
                : null;

            if ($subProducto !== null) {

                if (!isset($subcarteras[$subProducto])) {
                    $subcarteras[$subProducto] = 0;
                }

                $subcarteras[$subProducto]++;
            }

            /*
            Analizar columnas
           */

            foreach ($columnas as $indice => $nombre) {

                $valorOriginal = $datos[$indice] ?? '';

                /*
                 Aplicar ParserGeneral
               */

                $valor = $parser->limpiarTexto($valorOriginal);

                /*
                 Detectar caracteres dañados
               */

                if ($parser->tieneCaracteresDanados($valor)) {

                    $estadisticas[$indice]['con_reemplazo']++;

                    if (
                        count(
                            $estadisticas[$indice]['ejemplos_reemplazo']
                        ) < 3
                    ) {
                        $estadisticas[$indice]['ejemplos_reemplazo'][] =
                            $valor;
                    }
                }

                /*
                | Clasificar valor
                */

                if ($valor === null) {

                    $estadisticas[$indice]['null']++;

                } else {

                    $estadisticas[$indice]['llenos']++;

                    /*
                    | Guardar ejemplos
                    */

                    if (
                        count(
                            $estadisticas[$indice]['ejemplos']
                        ) < 3
                    ) {
                        $estadisticas[$indice]['ejemplos'][] =
                            $valor;
                    }
                }
            }
        }

        /*
        Mostrar resultados
        */

        $this->info(
            "========== PERFILADO RAC CON PARSER =========="
        );

        $this->info(
            "Registros encontrados: {$registros}"
        );

        $this->newLine();

        /*
         Subcarteras
        */

        $this->info(
            "========== SUBCARTERAS =========="
        );

        arsort($subcarteras);

        foreach ($subcarteras as $subcartera => $cantidad) {

            $this->line(
                "{$subcartera}: {$cantidad}"
            );
        }

        $this->newLine();

        /*
         Columnas
        */

        $this->info(
            "========== COLUMNAS =========="
        );

        foreach ($estadisticas as $estadistica) {

            $this->line(
                "{$estadistica['nombre']} | " .
                "Llenos: {$estadistica['llenos']} | " .
                "NULL: {$estadistica['null']} | " .
                "�: {$estadistica['con_reemplazo']}"
            );

            /*
           | Ejemplos normales
            */

            if (!empty($estadistica['ejemplos'])) {

                $this->line(
                    "  Ejemplos: " .
                    implode(
                        ' | ',
                        $estadistica['ejemplos']
                    )
                );
            }

            /*
             Ejemplos con caracteres dañados
           */

            if (!empty($estadistica['ejemplos_reemplazo'])) {

                $this->line(
                    "  Ejemplos �: " .
                    implode(
                        ' | ',
                        $estadistica['ejemplos_reemplazo']
                    )
                );
            }
        }

        $this->newLine();

        $this->info(
            "========== FIN DEL PERFILADO =========="
        );

        return Command::SUCCESS;
        }
    }