<?php

declare(strict_types=1);

use App\Controller\AccountWithdrawController;
use Hyperf\HttpServer\Router\Router;

Router::post('/account/{accountId}/balance/withdraw', [AccountWithdrawController::class, 'store']);
