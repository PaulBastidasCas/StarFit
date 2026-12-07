<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Cliente extends Model
{
    protected $table = 'clientes';

    protected $fillable = [
        'usuario_id',
        'nombres',
        'apellidos',
        'fecha_nacimiento',
        'fecha_nac_verificada_en',
        'telefono',
        'correo',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento'        => 'date',
            'fecha_nac_verificada_en' => 'datetime',
            'activo'                  => 'boolean',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function membresias(): HasMany
    {
        return $this->hasMany(Membresia::class, 'cliente_id');
    }

    public function membresiaActiva(): HasOne
    {
        return $this->hasOne(Membresia::class, 'cliente_id')
            ->where('estado', 'activa')
            ->latestOfMany('fecha_fin');
    }

    public function rutinas(): HasMany
    {
        return $this->hasMany(Rutina::class, 'cliente_id');
    }

    public function rutinaActiva(): HasOne
    {
        return $this->hasOne(Rutina::class, 'cliente_id')
            ->latestOfMany('semana_inicio');
    }

    public function asistencias(): HasMany
    {
        return $this->hasMany(Asistencia::class, 'cliente_id');
    }

    public function solicitudesFecha(): HasMany
    {
        return $this->hasMany(SolicitudFechaNacimiento::class, 'cliente_id');
    }
}
