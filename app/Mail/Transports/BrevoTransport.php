<?php

declare(strict_types=1);

namespace App\Mail\Transports;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

final class BrevoTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $apiKey,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $from = $email->getFrom()[0] ?? null;

        if (! $from instanceof Address) {
            throw new RuntimeException('El correo no tiene dirección de remitente configurada.');
        }

        $payload = array_filter([
            'sender' => array_filter([
                'email' => $from->getAddress(),
                'name'  => $from->getName() ?: null,
            ]),
            'to' => array_map(
                static fn (Address $addr): array => array_filter([
                    'email' => $addr->getAddress(),
                    'name'  => $addr->getName() ?: null,
                ]),
                $email->getTo()
            ),
            'subject'     => (string) $email->getSubject(),
            'htmlContent' => $email->getHtmlBody(),
            'textContent' => $email->getTextBody(),
        ], static fn ($value): bool => $value !== null && $value !== '');

        $response = Http::withHeaders([
            'api-key' => $this->apiKey,
            'accept'  => 'application/json',
        ])->post('https://api.brevo.com/v3/smtp/email', $payload);

        if ($response->failed()) {
            throw new RuntimeException('Error Brevo API (' . $response->status() . '): ' . $response->body());
        }
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}