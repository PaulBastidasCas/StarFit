<?php

declare(strict_types=1);

namespace App\Services;

use App\Mail\CodigoSeguridadMail;
use App\Models\Cliente;
use App\Models\Usuario;
use App\Support\Transaccion;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

final class SeguridadCuentaService
{
    private const TTL_CODIGO_MINUTOS = 15;
    private const MAX_INTENTOS_LOGIN = 5;
    private const MAX_INTENTOS_CODIGO = 5;

    public function enviarCodigoRegistro(string $email, string $nombres): void
    {
        $emailNorm = $this->normalizarEmail($email);

        $existe = Usuario::whereRaw('LOWER(email) = ?', [$emailNorm])->exists()
            || Cliente::whereRaw('LOWER(email) = ?', [$emailNorm])->exists();

        if ($existe) {
            throw ValidationException::withMessages([
                'email' => 'Este correo electrónico ya se encuentra registrado en el sistema.',
            ]);
        }

        $codigo = $this->generarYGuardarCodigo('registro', $emailNorm);

        Mail::to($emailNorm)->send(
            new CodigoSeguridadMail('registro', $codigo, self::TTL_CODIGO_MINUTOS, trim($nombres))
        );
    }

    public function confirmarCodigoRegistro(string $email, string $codigo): void
    {
        $emailNorm = $this->normalizarEmail($email);

        $this->validarCodigo('registro', $emailNorm, $codigo);

        Cache::put(
            $this->keyEmailVerificado($emailNorm),
            true,
            now()->addMinutes(30)
        );
    }

    public function correoRegistroVerificado(string $email): bool
    {
        return (bool) Cache::get($this->keyEmailVerificado($this->normalizarEmail($email)), false);
    }

    public function consumirVerificacionRegistro(string $email): void
    {
        Cache::forget($this->keyEmailVerificado($this->normalizarEmail($email)));
    }

    /**
     * @return array{bloqueado: bool, restantes: int}
     */
    public function registrarIntentoFallidoLogin(string $email): array
    {
        $emailNorm = $this->normalizarEmail($email);
        $keyFallos = $this->keyFallosLogin($emailNorm);

        $intentos = (int) Cache::get($keyFallos, 0) + 1;
        Cache::put($keyFallos, $intentos, now()->addHours(12));

        if ($intentos >= self::MAX_INTENTOS_LOGIN) {
            $this->notificarBloqueoSiAplica($emailNorm);

            return ['bloqueado' => true, 'restantes' => 0];
        }

        return [
            'bloqueado' => false,
            'restantes' => self::MAX_INTENTOS_LOGIN - $intentos,
        ];
    }

    public function estaBloqueadoPorIntentos(string $email): bool
    {
        $intentos = (int) Cache::get($this->keyFallosLogin($this->normalizarEmail($email)), 0);

        return $intentos >= self::MAX_INTENTOS_LOGIN;
    }

    public function limpiarIntentosLogin(string $email): void
    {
        $emailNorm = $this->normalizarEmail($email);
        Cache::forget($this->keyFallosLogin($emailNorm));
        Cache::forget($this->keyAvisoBloqueoEnviado($emailNorm));
    }

    public function solicitarRecuperacionPassword(string $email): void
    {
        $emailNorm = $this->normalizarEmail($email);
        $usuario = Usuario::whereRaw('LOWER(email) = ?', [$emailNorm])
            ->where('activo', true)
            ->first();

        if ($usuario === null) {
            return; 
        }

        $codigo = $this->generarYGuardarCodigo('recuperacion', $emailNorm);

        Mail::to($emailNorm)->send(
            new CodigoSeguridadMail('recuperacion', $codigo, self::TTL_CODIGO_MINUTOS, $usuario->nombre)
        );
    }

    public function restablecerPasswordConCodigo(
        string $email,
        string $codigo,
        string $nuevaPassword,
        string $tipo = 'recuperacion'
    ): void {
        $emailNorm = $this->normalizarEmail($email);

        $this->validarCodigo($tipo, $emailNorm, $codigo);

        $usuario = Usuario::whereRaw('LOWER(email) = ?', [$emailNorm])
            ->where('activo', true)
            ->first();

        if ($usuario === null) {
            throw ValidationException::withMessages([
                'email' => 'No existe una cuenta activa asociada a este correo.',
            ]);
        }

        Transaccion::run((int) $usuario->id, static function () use ($usuario, $nuevaPassword): void {
            $usuario->password = $nuevaPassword; 
            $usuario->save();
        });

        $this->limpiarIntentosLogin($emailNorm);
        Cache::forget($this->keyCodigo('bloqueo', $emailNorm));
        Cache::forget($this->keyCodigo('recuperacion', $emailNorm));
    }

    private function notificarBloqueoSiAplica(string $emailNorm): void
    {
        $keyAviso = $this->keyAvisoBloqueoEnviado($emailNorm);

        if (Cache::has($keyAviso)) {
            return; 
        }

        $usuario = Usuario::whereRaw('LOWER(email) = ?', [$emailNorm])
            ->where('activo', true)
            ->first();

        if ($usuario === null) {
            return;
        }

        $codigo = $this->generarYGuardarCodigo('bloqueo', $emailNorm);
        Cache::put($keyAviso, true, now()->addMinutes(self::TTL_CODIGO_MINUTOS));

        Mail::to($emailNorm)->send(
            new CodigoSeguridadMail('bloqueo', $codigo, self::TTL_CODIGO_MINUTOS, $usuario->nombre)
        );
    }

    private function generarYGuardarCodigo(string $tipo, string $emailNorm): string
    {
        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put(
            $this->keyCodigo($tipo, $emailNorm),
            [
                'hash'     => Hash::make($codigo),
                'intentos' => 0,
            ],
            now()->addMinutes(self::TTL_CODIGO_MINUTOS)
        );

        return $codigo;
    }

    private function validarCodigo(string $tipo, string $emailNorm, string $codigoIngresado): void
    {
        $key = $this->keyCodigo($tipo, $emailNorm);
        $registro = Cache::get($key);

        if (! is_array($registro) || ! isset($registro['hash'], $registro['intentos'])) {
            throw ValidationException::withMessages([
                'codigo' => 'El código ha expirado o no fue solicitado. Solicita uno nuevo.',
            ]);
        }

        if ((int) $registro['intentos'] >= self::MAX_INTENTOS_CODIGO) {
            Cache::forget($key);

            throw ValidationException::withMessages([
                'codigo' => 'Superaste el máximo de intentos para este código. Solicita uno nuevo.',
            ]);
        }

        if (! Hash::check(trim($codigoIngresado), (string) $registro['hash'])) {
            $registro['intentos'] = (int) $registro['intentos'] + 1;
            Cache::put($key, $registro, now()->addMinutes(self::TTL_CODIGO_MINUTOS));

            throw ValidationException::withMessages([
                'codigo' => 'El código ingresado es incorrecto.',
            ]);
        }

        Cache::forget($key);
    }

    private function normalizarEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    private function keyCodigo(string $tipo, string $emailNorm): string
    {
        return 'seguridad:codigo:' . $tipo . ':' . sha1($emailNorm);
    }

    private function keyEmailVerificado(string $emailNorm): string
    {
        return 'seguridad:registro_verificado:' . sha1($emailNorm);
    }

    private function keyFallosLogin(string $emailNorm): string
    {
        return 'seguridad:login_fallos:' . sha1($emailNorm);
    }

    private function keyAvisoBloqueoEnviado(string $emailNorm): string
    {
        return 'seguridad:aviso_bloqueo:' . sha1($emailNorm);
    }
}