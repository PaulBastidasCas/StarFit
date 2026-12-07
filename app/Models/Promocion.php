<?php

namespace App\Models;

use App\Models\Concerns\TieneImagen;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Promocion extends Model
{
    use TieneImagen;
    
    protected $table = 'promociones';

    protected $fillable = [
        'plan_id',
        'titulo',
        'descripcion',
        'condiciones',
        'fecha_inicio',
        'fecha_fin',
        'descuento_pct',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'descuento_pct' => 'decimal:2',
            'activa' => 'boolean',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }
}