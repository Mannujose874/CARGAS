<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubcreditoRac extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    /**
     * El CRM lee de la conexión CRM_CARTERA_CONEXION, igual que GENERAL.
     */
    public function getConnectionName()
    {
        $nombre = config('cargas.crm_conexion');

        return ($nombre && config('database.connections.' . $nombre))
            ? $nombre
            : parent::getConnectionName();
    }

    public function getTable()
    {
        return config('cargas.rac.tabla', 'subcreditos_rac');
    }
}
