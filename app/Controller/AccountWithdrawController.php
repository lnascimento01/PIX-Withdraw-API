<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\WithdrawApplicationService;
use App\Service\WithdrawRequestValidator;
use Psr\Http\Message\ResponseInterface;

final class AccountWithdrawController extends AbstractController
{
    public function __construct(
        private readonly WithdrawRequestValidator $validator,
        private readonly WithdrawApplicationService $service,
    ) {
    }

    public function store(string $accountId): ResponseInterface
    {
        $payload = $this->request->all();
        $request = $this->validator->validate($payload);
        $result = $this->service->withdraw($accountId, $request);

        return $this->response
            ->json([
                'message' => $result->message,
                'data' => $result->toArray(),
            ])
            ->withStatus($result->httpStatus);
    }
}
