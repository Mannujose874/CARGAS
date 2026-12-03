<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Comentario extends Model
{
    protected $fillable = [
        'user_id', 'cartera', 'registro_id',
        'resultado', 'telefono', 'fecha_promesa', 'monto_promesa', 'comentario',
    ];

    protected $casts = [
        'fecha_promesa' => 'date',
    ];

    public function autor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}