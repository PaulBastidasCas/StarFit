<?php

declare(strict_types=1);

namespace App\Support;

use DomainException;
use Illuminate\Database\QueryException;
use Throwable;

final class PostgresErrorMapper
{
    private const MENSAJE_GENERICO = 'No se pudo completar la operación. Inténtalo de nuevo o contacta al administrador.';

    private const CUSTOM_FALLBACKS = [
        'SF001' => ['status' => 422, 'message' => 'Stock insuficiente para completar la operación.'],
        'SF002' => ['status' => 403, 'message' => 'Este registro es histórico y no puede modificarse ni eliminarse.'],
        'SF003' => ['status' => 403, 'message' => 'No tienes permisos o no cumples la separación de funciones para esta acción.'],
        'SF004' => ['status' => 422, 'message' => 'La operación incumple una regla de negocio vigente.'],
        'SF005' => ['status' => 422, 'message' => 'Debes abrir un turno de caja antes de registrar cobros.'],
    ];

    private const CONSTRAINT_ERRORS = [
        '23P01' => ['status' => 422, 'message' => 'El rango de fechas se solapa con otra membresía existente.'],
        '23505' => ['status' => 422, 'message' => 'Ya existe un registro con esos datos únicos (correo, nombre o turno abierto).'],
        '23503' => ['status' => 409, 'message' => 'No se puede completar la operación porque el registro está vinculado a otros movimientos.'],
        '23514' => ['status' => 422, 'message' => 'Uno de los valores ingresados está fuera del rango permitido.'],
        '23502' => ['status' => 422, 'message' => 'Falta un dato obligatorio para completar la operación.'],
        '22P02' => ['status' => 422, 'message' => 'Uno de los valores ingresados no tiene el formato esperado.'],
        '42501' => ['status' => 403, 'message' => 'La aplicación no tiene permiso para realizar esta operación.'],
    ];

    /**
     * @return array{code: string, status: int, message: string}|null
     */
    public static function map(QueryException $exception): ?array
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());

        if (isset(self::CUSTOM_FALLBACKS[$sqlState])) {
            $config = self::CUSTOM_FALLBACKS[$sqlState];

            return [
                'code'    => $sqlState,
                'status'  => $config['status'],
                'message' => self::extractRaiseMessage($exception->getMessage()) ?? $config['message'],
            ];
        }

        if (isset(self::CONSTRAINT_ERRORS[$sqlState])) {
            $config = self::CONSTRAINT_ERRORS[$sqlState];

            return [
                'code'    => $sqlState,
                'status'  => $config['status'],
                'message' => $config['message'],
            ];
        }

        return null;
    }

    /**
     * Mensaje seguro para mostrar al usuario. Nunca devuelve SQL, nombres de host ni detalles internos:
     * las reglas de negocio (SF001–SF005) muestran su mensaje; el resto, un texto genérico, y el error
     * completo queda en el log.
     */
    public static function mensaje(Throwable $e): string
    {
        if ($e instanceof QueryException) {
            $mapeado = self::map($e);

            if ($mapeado === null) {
                report($e);
            }

            return $mapeado['message'] ?? self::MENSAJE_GENERICO;
        }

        if ($e instanceof DomainException) {
            return $e->getMessage();
        }

        report($e);

        return self::MENSAJE_GENERICO;
    }

    private static function extractRaiseMessage(string $rawMessage): ?string
    {
        if (preg_match('/ERROR:\s*(.+?)(?=\s*(?:CONTEXT:|DETAIL:|HINT:|LOCATION:|\(Connection:|$))/s', $rawMessage, $matches) === 1) {
            $clean = trim($matches[1]);

            return $clean !== '' ? $clean : null;
        }

        return null;
    }
}
