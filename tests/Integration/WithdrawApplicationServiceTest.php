<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\DTO\WithdrawRequestData;
use App\Exception\BusinessException;
use Tests\TestCase;

final class WithdrawApplicationServiceTest extends TestCase
{
    public function test_immediate_withdraw_succeeds_and_sends_email(): void
    {
        $accountId = $this->createAccount('500.00');

        $result = $this->service()->withdraw($accountId, new WithdrawRequestData(
            method: 'PIX',
            pixType: 'email',
            pixKey: 'fulano@email.com',
            amount: '150.75',
            schedule: null,
        ));

        $this->assertSame(201, $result->httpStatus);
        $this->assertTrue($result->done);
        $this->assertFalse($result->error);
        $this->assertSame('Saque realizado com sucesso.', $result->message);
        $this->assertSame('349.25', $this->db()->table('account')->where('id', $accountId)->value('balance'));

        $withdraw = $this->db()->table('account_withdraw')->where('id', $result->withdrawId)->first();
        $this->assertNotNull($withdraw);
        $this->assertSame(1, (int) $withdraw->done);
        $this->assertSame(0, (int) $withdraw->error);
        $this->assertNull($withdraw->error_reason);

        $pix = $this->db()->table('account_withdraw_pix')->where('account_withdraw_id', $result->withdrawId)->first();
        $this->assertNotNull($pix);
        $this->assertSame('email', $pix->type);
        $this->assertSame('fulano@email.com', $pix->key);

        $messages = $this->mailhogMessages();
        $this->assertCount(1, $messages);
        $messageJson = json_encode($messages[0], JSON_THROW_ON_ERROR);
        $this->assertStringContainsString('fulano@email.com', $messageJson);
        $this->assertStringContainsString('150.75', $messageJson);
    }

    public function test_immediate_withdraw_without_balance_persists_failure_and_keeps_balance(): void
    {
        $accountId = $this->createAccount('100.00');

        $result = $this->service()->withdraw($accountId, new WithdrawRequestData(
            method: 'PIX',
            pixType: 'email',
            pixKey: 'fulano@email.com',
            amount: '150.75',
            schedule: null,
        ));

        $this->assertSame(422, $result->httpStatus);
        $this->assertFalse($result->done);
        $this->assertTrue($result->error);
        $this->assertSame('100.00', $this->db()->table('account')->where('id', $accountId)->value('balance'));

        $withdraw = $this->db()->table('account_withdraw')->where('id', $result->withdrawId)->first();
        $this->assertNotNull($withdraw);
        $this->assertSame(0, (int) $withdraw->done);
        $this->assertSame(1, (int) $withdraw->error);
        $this->assertSame('Saldo insuficiente.', $withdraw->error_reason);

        $pix = $this->db()->table('account_withdraw_pix')->where('account_withdraw_id', $result->withdrawId)->first();
        $this->assertNotNull($pix);
        $this->assertCount(0, $this->mailhogMessages());
    }

    public function test_scheduled_withdraw_with_future_datetime_only_persists(): void
    {
        $accountId = $this->createAccount('500.00');
        $future = date('Y-m-d H:i', strtotime('+1 hour'));

        $result = $this->service()->withdraw($accountId, new WithdrawRequestData(
            method: 'PIX',
            pixType: 'email',
            pixKey: 'fulano@email.com',
            amount: '150.75',
            schedule: $future,
        ));

        $this->assertSame(202, $result->httpStatus);
        $this->assertTrue($result->scheduled);
        $this->assertFalse($result->done);
        $this->assertSame('500.00', $this->db()->table('account')->where('id', $accountId)->value('balance'));
        $this->assertCount(0, $this->mailhogMessages());
    }

    public function test_scheduled_withdraw_in_the_past_fails(): void
    {
        $this->expectException(BusinessException::class);

        $accountId = $this->createAccount('500.00');
        $past = date('Y-m-d H:i', strtotime('-1 hour'));

        $this->service()->withdraw($accountId, new WithdrawRequestData(
            method: 'PIX',
            pixType: 'email',
            pixKey: 'fulano@email.com',
            amount: '150.75',
            schedule: $past,
        ));
    }
}
