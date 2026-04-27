<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\WithdrawRequestData;
use App\Repository\WithdrawRepository;

final class PixWithdrawMethodHandler implements WithdrawMethodHandlerInterface
{
    public function __construct(private readonly WithdrawRepository $withdrawRepository)
    {
    }

    public function supports(string $method): bool
    {
        return strtoupper($method) === 'PIX';
    }

    public function persistDetails(string $withdrawId, WithdrawRequestData $request): void
    {
        $this->withdrawRepository->createWithdrawPix($withdrawId, $request->pixType, $request->pixKey);
    }

    public function recipientEmail(WithdrawRequestData $request): string
    {
        return $request->pixKey;
    }
}
