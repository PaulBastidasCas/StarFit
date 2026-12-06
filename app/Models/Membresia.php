<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Membresia extends Model
{
    protected $table = 'membresias';
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'precio' => 'decimal:2',
            'credito_aplicado' => 'decimal:2',
            'cancelada_en' => 'datetime',
            'reemplazada_en' => 'datetime',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function canceladaPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'cancelada_por');
    }

    public function membresiaOrigen(): BelongsTo
    {
        return $this->belongsTo(self::class, 'membresia_origen_id');
    }

    public function membresiaReemplazo(): HasOne
    {
        return $this->hasOne(self::class, 'membresia_origen_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(PagoMembresia::class, 'membresia_id');
    }

    public function asistencias(): HasMany
    {
        return $this->hasMany(Asistencia::class, 'membresia_id');
    }
}