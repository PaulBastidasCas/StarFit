<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Parametro extends Model
{
    protected $table = 'parametros';
    protected $primaryKey = 'clave';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['valor', 'descripcion'];

    protected function casts(): array
    {
        return ['valor' => 'decimal:2'];
    }
}