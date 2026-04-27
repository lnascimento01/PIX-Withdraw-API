<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\BusinessException;

final class WithdrawMethodHandlerResolver
{
    public function __construct(private readonly PixWithdrawMethodHandler $pixHandler)
    {
    }

    public function resolve(string $method): WithdrawMethodHandlerInterface
    {
        $handlers = [
            $this->pixHandler,
        ];

        foreach ($handlers as $handler) {
            if ($handler->supports($method)) {
                return $handler;
            }
        }

        throw new BusinessException('Método de saque não suportado.', 422);
    }
}
