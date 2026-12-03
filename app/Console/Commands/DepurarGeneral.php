<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\GeneralTxtReader;
use App\Services\ParserGeneral;

class DepurarGeneral extends Command
{
    protected $signature = 'general:depurar';
    protected $description = 'Revisa el TXT GENERAL y muestra valores inválidos en sal_sec';

    public function handle(
        GeneralTxtReader $reader,
        ParserGeneral $parser
    ) {
        $ruta = storage_path('app/imports/GENERAL_12_V331.txt');

        if (!file_exists($ruta)) {
            $this->error("No se encontró el archivo: $ruta");
            return;
        }

        $this->info("Leyendo archivo: $ruta");

        $handle = fopen($ruta, "r");
        $fila = 0;

        while (($line = fgets($handle)) !== false) {
            $fila++;
            $campos = explode(",", $line);

            // Ajusta el índice según la posición real de sal_sec en tu TXT
            $sal_sec = $campos[22] ?? null;

            $valorLimpio = $parser->limpiarSaldo($sal_sec);

            if ($valorLimpio === null) {
                $this->warn("Fila $fila: valor inválido en sal_sec -> " . var_export($sal_sec, true));
            }
        }

        fclose($handle);

        $this->info("Revisión terminada. Si viste 'valor inválido', esa fila es la que rompe la carga.");
    }
}
