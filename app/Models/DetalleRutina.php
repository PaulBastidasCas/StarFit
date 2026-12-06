<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleRutina extends Model
{
    protected $table = 'detalle_rutinas';
    public $timestamps = false;

    protected $fillable = ['rutina_id', 'dia_semana', 'orden', 'ejercicio', 'series', 'repeticiones'];

    public function rutina(): BelongsTo
    {
        return $this->belongsTo(Rutina::class, 'rutina_id');
    }
}