<?php

declare(strict_types=1);

namespace App\Service;

interface WithdrawMailerInterface
{
    public function sendWithdrawNotification(
        string $recipientEmail,
        string $processedAt,
        string $amount,
        string $pixType,
        string $pixKey,
    ): void;
}
