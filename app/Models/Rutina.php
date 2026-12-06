<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rutina extends Model
{
    protected $table = 'rutinas';

    protected $fillable = ['cliente_id', 'usuario_id', 'nombre', 'objetivo', 'semana_inicio', 'duracion_semanas'];

    protected function casts(): array
    {
        return [
            'semana_inicio' => 'date',
            'duracion_semanas' => 'integer',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function entrenador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleRutina::class, 'rutina_id')->orderBy('dia_semana')->orderBy('orden');
    }
}