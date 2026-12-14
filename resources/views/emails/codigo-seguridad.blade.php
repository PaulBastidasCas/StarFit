{{--
    Correo del código de seguridad. Los estilos van en línea a propósito: Gmail y Outlook
    ignoran <style> y los archivos CSS. Se usan tablas para que el diseño no se rompa en Outlook.
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark light">
    <title>Código de seguridad — StarFit</title>
</head>
<body style="margin:0; padding:0; background-color:#131312;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#131312;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px; background-color:#1b1b1a; border:1px solid #3b3a36; border-radius:8px;">
                    <tr>
                        <td align="center" style="padding:28px 24px 20px; background-color:#0c0c0b; border-radius:8px 8px 0 0; border-bottom:1px solid #3b3a36;">
                            <img src="{{ asset('img/logo-starfit-320.png') }}" width="160" alt="StarFit Exclusive Gym" style="display:block; width:160px; height:auto; border:0;">
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 28px 8px; font-family:Arial, Helvetica, sans-serif; font-size:15px; line-height:1.6; color:#ece9e2;">
                            <p style="margin:0 0 14px;">Hola{{ $nombre ? ' ' . $nombre : '' }},</p>

                            @if ($tipo === 'registro')
                                <p style="margin:0;">Usa este código para confirmar que el correo es tuyo y terminar tu registro en StarFit:</p>
                            @elseif ($tipo === 'bloqueo')
                                <p style="margin:0;">Hubo <strong>5 intentos fallidos</strong> de inicio de sesión y bloqueamos tu cuenta por seguridad. Usa este código para desbloquearla y elegir una contraseña nueva:</p>
                            @else
                                <p style="margin:0;">Pediste cambiar la contraseña de tu cuenta. Escribe este código en la página de StarFit:</p>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:20px 28px;">
                            <div style="display:inline-block; padding:16px 28px; background-color:#d7d8da; background-image:linear-gradient(180deg,#f6f6f4 0%,#d3d5d8 42%,#a7aaaf 52%,#e2e3e5 100%); border-radius:6px; font-family:'Arial Black', Impact, Arial, sans-serif; font-size:32px; letter-spacing:8px; color:#0c0c0b;">
                                {{ $codigo }}
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 28px 28px; font-family:Arial, Helvetica, sans-serif; font-size:13px; line-height:1.6; color:#8e8b84;">
                            El código caduca en {{ $minutosExpiracion }} minutos y solo sirve una vez. Si no fuiste tú, ignora este correo: tu cuenta sigue protegida.
                        </td>
                    </tr>
                </table>
                <p style="margin:16px 0 0; font-family:Arial, Helvetica, sans-serif; font-size:12px; color:#8e8b84;">
                    StarFit Exclusive Gym · Quinta San Rafaelos, Ibarra
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
