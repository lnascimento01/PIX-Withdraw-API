<?php

declare(strict_types=1);

namespace App\DTO;

final class WithdrawRequestData
{
    public function __construct(
        public readonly string $method,
        public readonly string $pixType,
        public readonly string $pixKey,
        public readonly string $amount,
        public readonly ?string $schedule,
    ) {
    }
}
