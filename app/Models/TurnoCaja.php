<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TurnoCaja extends Model
{
    protected $table = 'turnos_caja';
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'abierto_en' => 'datetime',
            'cerrado_en' => 'datetime',
            'revisado_en' => 'datetime',
            'fondo_inicial' => 'decimal:2',
            'efectivo_esperado' => 'decimal:2',
            'transferencias' => 'decimal:2',
            'efectivo_contado' => 'decimal:2',
            'diferencia' => 'decimal:2',
        ];
    }

    public function abiertoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'abierto_por');
    }

    public function cerradoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'cerrado_por');
    }

    public function revisadoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'revisado_por');
    }

    public function pagosMembresia(): HasMany
    {
        return $this->hasMany(PagoMembresia::class, 'turno_id');
    }

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class, 'turno_id');
    }

    public function solicitudesFechaNacimiento(): HasMany
    {
        return $this->hasMany(SolicitudFechaNacimiento::class, 'turno_id');
    }
}