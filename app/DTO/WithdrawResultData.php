<?php

declare(strict_types=1);

namespace App\DTO;

final class WithdrawResultData
{
    public function __construct(
        public readonly string $withdrawId,
        public readonly string $accountId,
        public readonly string $method,
        public readonly string $amount,
        public readonly bool $scheduled,
        public readonly ?string $scheduledFor,
        public readonly bool $done,
        public readonly bool $error,
        public readonly ?string $errorReason,
        public readonly ?string $processedAt,
        public readonly int $httpStatus,
        public readonly string $message,
    ) {
    }

    public function toArray(): array
    {
        return [
            'withdraw_id' => $this->withdrawId,
            'account_id' => $this->accountId,
            'method' => $this->method,
            'amount' => $this->amount,
            'scheduled' => $this->scheduled,
            'scheduled_for' => $this->scheduledFor,
            'done' => $this->done,
            'error' => $this->error,
            'error_reason' => $this->errorReason,
            'processed_at' => $this->processedAt,
        ];
    }
}
