<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Beneficio extends Model
{
    protected $table = 'beneficios';

    protected $fillable = ['nombre', 'descripcion', 'es_zona_humeda'];

    protected function casts(): array
    {
        return ['es_zona_humeda' => 'boolean'];
    }

    public function planes(): BelongsToMany
    {
        return $this->belongsToMany(Plan::class, 'plan_beneficio', 'beneficio_id', 'plan_id')
            ->withPivot('detalle');
    }
}