<?php

namespace App\Services;

class ParserGeneral
{
    /*
     * Limpia un valor de texto proveniente del TXT.
     * Reglas:
      - Elimina espacios al inicio y final.
      - Convierte NULL a null.
      - Convierte valores vacíos a null.
      - Elimina comillas exteriores.
      - Conserva ceros iniciales.
      - Normaliza a UTF-8 válido.
      - Elimina caracteres de control dañados.
     */
    public function limpiarTexto(?string $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        // Eliminar espacios al inicio y final
        $valor = trim($valor);

        // Si está vacío
        if ($valor === '') {
            return null;
        }

        // Detectar NULL escrito como texto
        if (strtoupper($valor) === 'NULL') {
            return null;
        }

        // Eliminar comillas exteriores
        if (
            strlen($valor) >= 2 &&
            (
                ($valor[0] === '"' && substr($valor, -1) === '"') ||
                ($valor[0] === "'" && substr($valor, -1) === "'")
            )
        ) {
            $valor = substr($valor, 1, -1);
            $valor = trim($valor);
        }

        if ($valor === '') {
            return null;
        }

        // Normalizar a UTF-8 válido
        $valor = mb_convert_encoding($valor, 'UTF-8', 'UTF-8');

        // Eliminar caracteres de control o inválidos
        $valor = preg_replace('/[^\P{C}]+/u', '', $valor);

        return $valor;
    }




    /**
     * Detecta caracteres dañados comunes.
     */
    public function tieneCaracteresDanados(?string $valor): bool
    {
        if ($valor === null) {
            return false;
        }

        // Buscar símbolos problemáticos
        $caracteresInvalidos = ['�', '?', '¿', 'ï', '½'];
        foreach ($caracteresInvalidos as $c) {
            if (str_contains($valor, $c)) {
                return true;
            }
        }
        return false;
    }




    public function limpiarNombre(?string $valor): ?string
{
    $valor = $this->limpiarTexto($valor);

    if ($valor === null) {
        return null;
    }

    // Recortar si excede el límite de la columna
    if (strlen($valor) > 75) {
        \Log::warning("Nombre demasiado largo, recortado: " . var_export($valor, true));
        $valor = substr($valor, 0, 75);
    }

    return $valor;
}



        




   

        /**
 * Limpia teléfonos.
 *
 * Reglas:
 * - NULL o vacío -> null
 * - "Sin Telefono" -> null
 * - Solo acepta valores numéricos
 * - Conserva el número limpio
 */
public function limpiarTelefono(?string $valor): ?string
{
    $valor = $this->limpiarTexto($valor);

    if ($valor === null) {
        return null;
    }

    // Valores que indican que no existe teléfono
    $sinTelefono = [
        'SIN TELEFONO',
        'SIN TELÉFONO',
        'NO TIENE',
        'NO TIENE TELEFONO',
        'NO TIENE TELÉFONO',
        'N/A',
        'NA',
        'S/T',
    ];

    if (in_array(strtoupper($valor), $sinTelefono, true)) {
        return null;
    }

    // Eliminar espacios, guiones y paréntesis
    $valor = preg_replace('/[\s\-\(\)\.]+/', '', $valor);

    // Si después de limpiar no es numérico, se considera inválido
    if (!ctype_digit($valor)) {
        return null;
    }

    return $valor;
}










    /**
     * Limpia correos electrónicos.
     */
    public function limpiarEmail(?string $valor): ?string
    {
        return $this->limpiarTexto($valor);
    }







    /**
     * Limpia direcciones (calle, colonia, municipio, estado).
     */
    public function limpiarDireccion(?string $valor): ?string
    {
        return $this->limpiarTexto($valor);
    }







    /**
     * Limpia fechas en formato YYYY-MM-DD.
     */
    public function limpiarFecha(?string $valor): ?string
    {
        $valor = $this->limpiarTexto($valor);

        if ($valor === null) {
            return null;
        }

        $fecha = \DateTime::createFromFormat('Y-m-d', $valor);
        $errores = \DateTime::getLastErrors();

        if ($errores === false) {
            $errores = ['warning_count' => 0, 'error_count' => 0];
        }

        if ($fecha === false || $errores['warning_count'] > 0 || $errores['error_count'] > 0) {
            return null;
        }

        return $fecha->format('Y-m-d');
    }



    /**
 * Limpia y valida RFC o identificadores similares.
 * - Aplica limpieza básica de texto.
 * - Recorta a máximo 25 caracteres (límite de la columna).
 */
public function limpiarRFC(?string $valor): ?string
{
    $valor = $this->limpiarTexto($valor);

    if ($valor === null) {
        return null;
    }

    // Recortar si excede el límite de la columna
    if (strlen($valor) > 25) {
        $valor = substr($valor, 0, 25);
    }

    return $valor;
}


public function limpiarSaldo(?string $valor): ?float
{
    $valor = $this->limpiarTexto($valor);

    if ($valor === null) {
        return null;
    }

    // Eliminar espacios
    $valor = trim($valor);

    // Eliminar comas usadas como separadores de miles
    $valor = str_replace(',', '', $valor);

    // Permitir únicamente números con punto decimal
    if (!preg_match('/^\d+(\.\d+)?$/', $valor)) {
        \Log::warning(
            "Saldo inválido detectado: " . var_export($valor, true)
        );

        return null;
    }

    $num = (float) $valor;

    // Validar que el número pueda ser representado correctamente
    if (!is_finite($num)) {
        \Log::warning(
            "Saldo fuera de rango: " . var_export($valor, true)
        );

        return null;
    }

    return $num;
}




}
