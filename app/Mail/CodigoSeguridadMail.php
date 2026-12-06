<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class CodigoSeguridadMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $tipo,
        public readonly string $codigo,
        public readonly int $minutosExpiracion = 15,
        public readonly ?string $nombre = null,
    ) {}

    public function envelope(): Envelope
    {
        $asunto = match ($this->tipo) {
            'registro'     => 'Verifica tu correo — StarFit',
            'bloqueo'      => 'Cuenta bloqueada por intentos fallidos — StarFit',
            'recuperacion' => 'Código para restablecer tu contraseña — StarFit',
            default        => 'Código de seguridad — StarFit',
        };

        return new Envelope(subject: $asunto);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.codigo-seguridad',
        );
    }
}