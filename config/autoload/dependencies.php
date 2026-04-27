<?php

declare(strict_types=1);

use App\Service\WithdrawMethodHandlerInterface;
use App\Service\PixWithdrawMethodHandler;
use App\Service\WithdrawMailer;
use App\Service\WithdrawMailerInterface;

return [
    WithdrawMethodHandlerInterface::class => PixWithdrawMethodHandler::class,
    WithdrawMailerInterface::class => WithdrawMailer::class,
];
