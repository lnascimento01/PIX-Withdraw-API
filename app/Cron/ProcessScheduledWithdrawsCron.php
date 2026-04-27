<?php

declare(strict_types=1);

namespace App\Cron;

use App\Service\WithdrawApplicationService;
use Hyperf\Crontab\Annotation\Crontab;
use Psr\Log\LoggerInterface;
use Throwable;

#[Crontab(rule: '*/5 * * * * *', name: 'process_scheduled_pix_withdraws', memo: 'Process scheduled PIX withdraws every 5 seconds')]
final class ProcessScheduledWithdrawsCron
{
    public function __construct(
        private readonly WithdrawApplicationService $service,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(): void
    {
        try {
            $this->service->processDueScheduledWithdraws();
        } catch (Throwable $throwable) {
            $this->logger->error('Scheduled withdraw cron failed', [
                'message' => $throwable->getMessage(),
                'exception' => $throwable::class,
            ]);
        }
    }
}
