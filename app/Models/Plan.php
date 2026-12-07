<?php

namespace App\Models;

use App\Models\Concerns\TieneImagen;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use TieneImagen;

    protected $table = 'planes';

    protected $fillable = ['nombre', 'duracion_dias', 'precio', 'descripcion', 'activo'];

    protected function casts(): array
    {
        return [
            'duracion_dias' => 'integer',
            'precio' => 'decimal:2',
            'activo' => 'boolean',
        ];
    }

    public function beneficios(): BelongsToMany
    {
        return $this->belongsToMany(Beneficio::class, 'plan_beneficio', 'plan_id', 'beneficio_id')
            ->withPivot('detalle');
    }

    public function promociones(): HasMany
    {
        return $this->hasMany(Promocion::class, 'plan_id');
    }
}