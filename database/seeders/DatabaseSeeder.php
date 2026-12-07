<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\Usuario;
use App\Support\Transaccion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Transaccion::run(null, static function (): void {
            $rolAdmin = Rol::where('nombre', 'admin')->firstOrFail();

            Usuario::firstOrCreate(
                ['email' => 'admin@starfit.local'],
                [
                    'rol_id'            => $rolAdmin->id,
                    'nombre'            => 'Administrador StarFit',
                    'password'          => Hash::make('Admin12345*'),
                    'activo'            => true,
                    'email_verified_at' => now(),
                ]
            );
        });
    }
}