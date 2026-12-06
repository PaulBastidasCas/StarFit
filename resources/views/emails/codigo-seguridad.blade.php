<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Código de seguridad - StarFit</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.5; padding: 24px;">
    <div style="max-width: 480px; margin: 0 auto; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px;">
        <h2 style="margin-top: 0; color: #111827;">StarFit</h2>

        <p>Hola{{ $nombre ? ' ' . e($nombre) : '' }},</p>

        @if ($tipo === 'registro')
            <p>Usa el siguiente código para confirmar que este correo electrónico te pertenece y completar tu registro:</p>
        @elseif ($tipo === 'bloqueo')
            <p>Detectamos <strong>5 intentos fallidos</strong> de inicio de sesión en tu cuenta y la hemos bloqueado temporalmente por seguridad. Ingresa este código para desbloquearla y establecer una nueva contraseña:</p>
        @else
            <p>Recibimos una solicitud para cambiar la contraseña de tu cuenta. Ingresa el siguiente código en la plataforma:</p>
        @endif

        <div style="margin: 24px 0; padding: 16px; background-color: #f3f4f6; border-radius: 6px; text-align: center; font-size: 28px; font-weight: bold; letter-spacing: 6px; color: #111827;">
            {{ $codigo }}
        </div>

        <p style="font-size: 13px; color: #6b7280;">
            Este código caduca en {{ $minutosExpiracion }} minutos y solo puede usarse una vez. Si no realizaste esta acción, ignora este mensaje.
        </p>
    </div>
</body>
</html>