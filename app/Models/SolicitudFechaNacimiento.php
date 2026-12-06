<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitudFechaNacimiento extends Model
{
    protected $table = 'solicitudes_fecha_nacimiento';
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'fecha_anterior' => 'date',
            'fecha_nueva' => 'date',
            'tarifa' => 'decimal:2',
            'revisada_en' => 'datetime',
            'aplicada_en' => 'datetime',
            'exonerada' => 'boolean',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function solicitadaPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'solicitada_por');
    }

    public function revisadaPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'revisada_por');
    }

    public function aplicadaPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'aplicada_por');
    }

    public function turno(): BelongsTo
    {
        return $this->belongsTo(TurnoCaja::class, 'turno_id');
    }
}