<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ImagenPorEliminar extends Model
{
    protected $table = 'imagenes_por_eliminar';

    public $timestamps = false;

    protected $fillable = ['intentos', 'ultimo_error', 'eliminada_en'];

    protected $casts = [
        'encolada_en'  => 'datetime',
        'eliminada_en' => 'datetime',
        'intentos'     => 'integer',
    ];

    public function scopePendientes(Builder $query): Builder
    {
        return $query->whereNull('eliminada_en')->where('intentos', '<', 10);
    }
}