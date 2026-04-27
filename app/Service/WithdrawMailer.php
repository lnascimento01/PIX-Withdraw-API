<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use function Hyperf\Support\env;

final class WithdrawMailer implements WithdrawMailerInterface
{
    private Mailer $mailer;

    public function __construct()
    {
        $dsn = (string) env('MAIL_MAILER_DSN', 'smtp://mailhog:1025');
        $this->mailer = new Mailer(Transport::fromDsn($dsn));
    }

    public function sendWithdrawNotification(
        string $recipientEmail,
        string $processedAt,
        string $amount,
        string $pixType,
        string $pixKey,
    ): void {
        $message = (new Email())
            ->from(new Address(
                (string) env('MAIL_FROM_ADDRESS', 'no-reply@example.com'),
                (string) env('MAIL_FROM_NAME', 'PIX Withdrawal API'),
            ))
            ->to($recipientEmail)
            ->subject('Saque PIX processado')
            ->text(implode("\n", [
                'Seu saque foi processado com sucesso.',
                'Data/hora: ' . $processedAt,
                'Valor: ' . $amount,
                'PIX type: ' . $pixType,
                'PIX key: ' . $pixKey,
            ]));

        $this->mailer->send($message);
    }
}
