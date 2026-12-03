<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CargaHistorial extends Model
{
    protected $table = 'cargas_historial';

    protected $fillable = [
        'lote_id',
        'cartera',
        'modo',
        'estado',
        'mensaje',
        'procesados',
        'insertados',
        'total',
        'terminado',
        'error',
        'usuario_id',
    ];

    protected $casts = [
        'terminado' => 'boolean',
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
