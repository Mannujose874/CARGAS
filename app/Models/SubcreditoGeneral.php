<?php
// app/Models/SubcreditoGeneral.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubcreditoGeneral extends Model
{
    protected $primaryKey = 'num_sub';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $guarded = [];

    /**
     * El CRM lee de la conexión CRM_CARTERA_CONEXION (local o hosting),
     * independiente de la conexión donde escriben las cargas.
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
        return config('cargas.general.tabla', 'subcreditos_general');
    }
}
