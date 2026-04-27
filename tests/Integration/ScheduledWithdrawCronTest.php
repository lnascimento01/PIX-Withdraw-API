<?php

declare(strict_types=1);

namespace Tests\Integration;

use Tests\TestCase;

final class ScheduledWithdrawCronTest extends TestCase
{
    public function test_cron_processes_scheduled_withdraw_with_balance_and_sends_email(): void
    {
        $accountId = $this->createAccount('500.00');
        $withdrawId = $this->createScheduledWithdrawRecord(
            accountId: $accountId,
            amount: '150.75',
            scheduledFor: date('Y-m-d H:i:s', strtotime('-1 minute')),
        );

        $processed = $this->service()->processDueScheduledWithdraws();

        $this->assertSame(1, $processed);
        $this->assertSame('349.25', $this->db()->table('account')->where('id', $accountId)->value('balance'));

        $withdraw = $this->db()->table('account_withdraw')->where('id', $withdrawId)->first();
        $this->assertNotNull($withdraw);
        $this->assertSame(1, (int) $withdraw->done);
        $this->assertSame(0, (int) $withdraw->error);
        $this->assertNotNull($withdraw->processed_at);

        $messages = $this->mailhogMessages();
        $this->assertCount(1, $messages);
        $messageJson = json_encode($messages[0], JSON_THROW_ON_ERROR);
        $this->assertStringContainsString('fulano@email.com', $messageJson);
        $this->assertStringContainsString('150.75', $messageJson);
    }

    public function test_cron_marks_scheduled_withdraw_failed_when_balance_is_insufficient(): void
    {
        $accountId = $this->createAccount('100.00');
        $withdrawId = $this->createScheduledWithdrawRecord(
            accountId: $accountId,
            amount: '150.75',
            scheduledFor: date('Y-m-d H:i:s', strtotime('-1 minute')),
        );

        $processed = $this->service()->processDueScheduledWithdraws();

        $this->assertSame(1, $processed);
        $this->assertSame('100.00', $this->db()->table('account')->where('id', $accountId)->value('balance'));

        $withdraw = $this->db()->table('account_withdraw')->where('id', $withdrawId)->first();
        $this->assertNotNull($withdraw);
        $this->assertSame(0, (int) $withdraw->done);
        $this->assertSame(1, (int) $withdraw->error);
        $this->assertSame('Saldo insuficiente.', $withdraw->error_reason);
        $this->assertCount(0, $this->mailhogMessages());
    }

    public function test_cron_does_not_reprocess_completed_or_failed_rows(): void
    {
        $accountId = $this->createAccount('500.00');
        $doneWithdrawId = $this->createScheduledWithdrawRecord(
            accountId: $accountId,
            amount: '50.00',
            scheduledFor: date('Y-m-d H:i:s', strtotime('-1 minute')),
        );
        $failedWithdrawId = $this->createScheduledWithdrawRecord(
            accountId: $this->createAccount('10.00'),
            amount: '50.00',
            scheduledFor: date('Y-m-d H:i:s', strtotime('-1 minute')),
        );

        $firstRun = $this->service()->processDueScheduledWithdraws();
        $secondRun = $this->service()->processDueScheduledWithdraws();

        $this->assertSame(2, $firstRun);
        $this->assertSame(0, $secondRun);

        $doneWithdraw = $this->db()->table('account_withdraw')->where('id', $doneWithdrawId)->first();
        $failedWithdraw = $this->db()->table('account_withdraw')->where('id', $failedWithdrawId)->first();

        $this->assertSame(1, (int) $doneWithdraw->done);
        $this->assertSame(1, (int) $failedWithdraw->error);
    }
}
