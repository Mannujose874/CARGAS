<?php
// app/Models/GestorAcceso.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GestorAcceso extends Model
{
    protected $fillable = ['user_id', 'cartera', 'columnas_visibles', 'activo'];

    protected $casts = [
        'columnas_visibles' => 'array',
        'activo' => 'boolean',
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}