<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Auditoria extends Model
{
    protected $table = 'auditoria';
    protected $guarded = ['*'];
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'datos_antes' => 'array',
            'datos_despues' => 'array',
            'fecha' => 'datetime',
        ];
    }

    public function usuarioApp(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_app_id');
    }
}