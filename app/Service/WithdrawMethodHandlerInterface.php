<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\WithdrawRequestData;

interface WithdrawMethodHandlerInterface
{
    public function supports(string $method): bool;

    public function persistDetails(string $withdrawId, WithdrawRequestData $request): void;

    public function recipientEmail(WithdrawRequestData $request): string;
}
