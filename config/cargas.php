<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Carga GENERAL
    |--------------------------------------------------------------------------
    |
    | tabla     : tabla real que consulta el CRM. Para pruebas, pon en .env
    |             CARGA_GENERAL_TABLA=subcreditos_alivio2 (una COPIA).
    |             Si no se define, usa subcreditos_general.
    |
    | conexion  : conexión de config/database.php donde vive esa tabla.
    |             Si no existe una conexión con ese nombre, se usa la
    |             conexión por defecto (DB_* del .env).
    |
    | minutos_sin_avance : una carga sin actualizarse por más de estos
    |             minutos se considera detenida y deja de bloquear nuevas cargas.
    |
    */

    /*
    | crm_conexion : conexión de la que LEE el CRM la cartera (modelo
    |                SubcreditoGeneral). 'local' o 'hosting'.
    */
    'crm_conexion' => env('CRM_CARTERA_CONEXION', 'hosting'),

    'general' => [
        'tabla' => env('CARGA_GENERAL_TABLA', 'subcreditos_general'),
        // Bases donde se aplica cada carga, separadas por coma.
        // La PRIMERA es la principal (la que se muestra y compara).
        // Ej.: CARGA_GENERAL_CONEXIONES=hosting,local
        'conexiones' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('CARGA_GENERAL_CONEXIONES', env('CARGA_GENERAL_CONEXION', 'hosting')))
        ))),
        'minutos_sin_avance' => 30,
    ],

    /*
    | RAC: tabla y bases donde se aplica cada carga (separadas por coma).
    | Por defecto SOLO en la base local. Cuando se pase a la nube:
    |   CARGA_RAC_CONEXIONES=hosting      (solo nube)
    |   CARGA_RAC_CONEXIONES=hosting,local (las dos)
    | Para pruebas con una copia: CARGA_RAC_TABLA=subcreditos_rac_prueba
    */
    'rac' => [
        'tabla' => env('CARGA_RAC_TABLA', 'subcreditos_rac'),
        'conexiones' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('CARGA_RAC_CONEXIONES', 'local'))
        ))),
    ],

];
