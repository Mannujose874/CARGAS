<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\GeneralTxtReader;
use App\Services\ParserGeneral;

class CargarGeneral extends Command
{
    protected $signature = 'general:cargar';

    protected $description = 'Higieniza y carga el TXT GENERAL en subcreditos_general';

    public function handle(
        GeneralTxtReader $reader,
        ParserGeneral $parser
    ) {
        $ruta = storage_path(
            'app/imports/GENERAL_12_V333.txt'
        );

        /*
        |--------------------------------------------------------------------------
        | Verificar archivo
        |--------------------------------------------------------------------------
        */

        if (!file_exists($ruta)) {

            $this->error(
                'No se encontró el archivo:'
            );

            $this->error($ruta);

            return Command::FAILURE;
        }

        $this->info(
            '========== CARGA GENERAL =========='
        );

        $this->info(
            'Archivo: GENERAL_12_V333.txt'
        );

        $this->newLine();

        /*
        |--------------------------------------------------------------------------
        | Estado inicial
        |--------------------------------------------------------------------------
        */

        $registrosIniciales = DB::table(
            'subcreditos_general'
        )->count();

        $this->info(
            "Registros actuales en BD: {$registrosIniciales}"
        );

        $this->newLine();

        /*
        |--------------------------------------------------------------------------
        | Vaciar tabla
        |--------------------------------------------------------------------------
        */

        $this->warn(
            'Se realizará TRUNCATE de subcreditos_general.'
        );

        DB::table(
            'subcreditos_general'
        )->truncate();

        $this->info(
            'Tabla vaciada correctamente.'
        );

        $this->newLine();

        /*
        |--------------------------------------------------------------------------
        | Configuración de carga
        |--------------------------------------------------------------------------
        */

        $bloque = [];

        $tamanoBloque = 1000;

        $totalProcesados = 0;

        $totalInsertados = 0;

        $numeroBloque = 0;

        /*
        |--------------------------------------------------------------------------
        | Leer TXT
        |--------------------------------------------------------------------------
        */

        foreach ($reader->leerFilas($ruta) as $fila) {

            $datos = $fila['datos'];

            /*
            |--------------------------------------------------------------------------
            | Higienización
            |--------------------------------------------------------------------------
            */

            $datosLimpios = [];

            foreach ($datos as $indice => $valor) {

                $datosLimpios[$indice] =
                    $parser->limpiarTexto($valor);
            }

            /*
            |--------------------------------------------------------------------------
            | Preparar registro
            |--------------------------------------------------------------------------
            */
$registro = [

    'num_cre' =>
        $datosLimpios[0],

    'num_sub' =>
        $datosLimpios[1],

    'nom_deu' =>
        $parser->limpiarNombre(
            $datosLimpios[2]
        ),

    'prod_deu' =>
        $datosLimpios[3],

    'sub_prod' =>
        $datosLimpios[4],

    'rfc_deu' =>
        $parser->limpiarRFC(
            $datosLimpios[5]
        ),

    'grupo' =>
        $datosLimpios[6],

    'buck_deu' =>
        $datosLimpios[7],

    'num_cont' =>
        $datosLimpios[8],

    'fech_ini_cont' =>
        $parser->limpiarFecha(
            $datosLimpios[9]
        ),

    'ref_pag' =>
        $datosLimpios[10],

    'tel_per' =>
        $parser->limpiarTelefono(
            $datosLimpios[11]
        ),

    'email' =>
        $parser->limpiarEmail(
            $datosLimpios[12]
        ),

    'nom_ref_p' =>
        $parser->limpiarNombre(
            $datosLimpios[13]
        ),

    'num_ref_p' =>
        $parser->limpiarTelefono(
            $datosLimpios[14]
        ),

    'sal_pri' =>
        $parser->limpiarSaldo(
            $datosLimpios[15]
        ),

    'sal_sec' =>
        $parser->limpiarSaldo(
            $datosLimpios[16]
        ),

    'sal_ter' =>
        $parser->limpiarSaldo(
            $datosLimpios[17]
        ),

    'sal_cua' =>
        $parser->limpiarSaldo(
            $datosLimpios[18]
        ),

    'dir_calle' =>
        $parser->limpiarDireccion(
            $datosLimpios[19]
        ),

    'dir_col' =>
        $parser->limpiarDireccion(
            $datosLimpios[20]
        ),

    'dir_mun' =>
        $parser->limpiarDireccion(
            $datosLimpios[21]
        ),

    'dir_est' =>
        $parser->limpiarDireccion(
            $datosLimpios[22]
        ),

    'agen_asig' =>
        $datosLimpios[23],

    'fech_asig' =>
        $parser->limpiarFecha(
            $datosLimpios[24]
        ),

    'fech_carg' =>
        $parser->limpiarFecha(
            $datosLimpios[25]
        ),
];

            $bloque[] = $registro;

            $totalProcesados++;

            /*
            |--------------------------------------------------------------------------
            | Insertar bloque
            |--------------------------------------------------------------------------
            */

            if (count($bloque) >= $tamanoBloque) {

                $numeroBloque++;

                try {

                    DB::table(
                        'subcreditos_general'
                    )->insert($bloque);

                    $totalInsertados += count($bloque);

                    $this->info(
                        "Bloque {$numeroBloque}: " .
                        count($bloque) .
                        " insertados | " .
                        "Total: {$totalInsertados}"
                    );

                } catch (\Throwable $e) {

                    $this->error(
                        "ERROR en el bloque {$numeroBloque}"
                    );

                    $this->error(
                        $e->getMessage()
                    );

                    return Command::FAILURE;
                }

                /*
                |--------------------------------------------------------------------------
                | Liberar memoria
                |--------------------------------------------------------------------------
                */

                $bloque = [];

                gc_collect_cycles();
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Insertar último bloque
        |--------------------------------------------------------------------------
        */

        if (!empty($bloque)) {

            $numeroBloque++;

            try {

                DB::table(
                    'subcreditos_general'
                )->insert($bloque);

                $totalInsertados += count($bloque);

                $this->info(
                    "Bloque {$numeroBloque}: " .
                    count($bloque) .
                    " insertados | " .
                    "Total: {$totalInsertados}"
                );

            } catch (\Throwable $e) {

                $this->error(
                    "ERROR en el bloque {$numeroBloque}"
                );

                $this->error(
                    $e->getMessage()
                );

                return Command::FAILURE;
            }

            $bloque = [];

            gc_collect_cycles();
        }

        /*
        |--------------------------------------------------------------------------
        | Comprobar resultado
        |--------------------------------------------------------------------------
        */

        $totalBD = DB::table(
            'subcreditos_general'
        )->count();

        $this->newLine();

        $this->info(
            '========== RESULTADO =========='
        );

        $this->info(
            "Registros procesados: {$totalProcesados}"
        );

        $this->info(
            "Registros insertados: {$totalInsertados}"
        );

        $this->info(
            "Registros en BD: {$totalBD}"
        );

        $this->newLine();

        /*
        |--------------------------------------------------------------------------
        | Validación final
        |--------------------------------------------------------------------------
        */

        if (
    $totalProcesados === $totalInsertados &&
    $totalInsertados === $totalBD
) {

    $this->info(
        'CARGA COMPLETADA CORRECTAMENTE.'
    );

    return Command::SUCCESS;
}

$this->error(
    'LA CARGA NO COINCIDE CON LOS REGISTROS PROCESADOS.'
);

return Command::FAILURE;
    }
}