<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\Usuario;
use App\Support\Transaccion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Crea el primer administrador con los datos de STARFIT_ADMIN_* del .env.
     * La base solo permite crear una cuenta sin sesión cuando todavía no existe ningún administrador activo.
     */
    public function run(): void
    {
        $email = mb_strtolower(trim((string) env('STARFIT_ADMIN_EMAIL', '')));
        $password = (string) env('STARFIT_ADMIN_PASSWORD', '');

        if ($email === '' || strlen($password) < 12) {
            throw new RuntimeException('Define STARFIT_ADMIN_EMAIL y STARFIT_ADMIN_PASSWORD (mínimo 12 caracteres) en el .env antes de ejecutar el seeder.');
        }

        Transaccion::run(null, static function () use ($email, $password): void {
            $rolAdmin = Rol::where('nombre', 'admin')->firstOrFail();

            Usuario::firstOrCreate(
                ['email' => $email],
                [
                    'rol_id'            => $rolAdmin->id,
                    'nombre'            => (string) env('STARFIT_ADMIN_NAME', 'Administrador StarFit'),
                    'password'          => Hash::make($password),
                    'activo'            => true,
                    'email_verified_at' => now(),
                ]
            );
        });
    }
}
