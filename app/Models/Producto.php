<?php

namespace App\Models;

use App\Models\Concerns\TieneImagen;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producto extends Model
{
    use TieneImagen;

    protected $table = 'productos';

    protected $fillable = ['nombre', 'precio', 'stock', 'stock_minimo', 'activo'];

    protected function casts(): array
    {
        return [
            'precio'       => 'decimal:2',
            'stock'        => 'integer',
            'stock_minimo' => 'integer',
            'activo'       => 'boolean',
        ];
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class, 'producto_id');
    }
}