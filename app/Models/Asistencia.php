<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Asistencia extends Model
{
    protected $table = 'asistencias';
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'entrada_en' => 'datetime',
            'salida_en' => 'datetime',
            'salida_automatica' => 'boolean',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function membresia(): BelongsTo
    {
        return $this->belongsTo(Membresia::class, 'membresia_id');
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'registrado_por');
    }

    public function salidaRegistradaPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'salida_registrada_por');
    }
}