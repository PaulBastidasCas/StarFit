<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    protected $table = 'clientes';

    protected $fillable = [
        'usuario_id',
        'nombres',
        'apellidos',
        'fecha_nacimiento',
        'telefono',
        'correo',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
            'fecha_nac_verificada_en' => 'datetime',
            'activo' => 'boolean',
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

    public function rutinas(): HasMany
    {
        return $this->hasMany(Rutina::class, 'cliente_id');
    }

    public function asistencias(): HasMany
    {
        return $this->hasMany(Asistencia::class, 'cliente_id');
    }
}