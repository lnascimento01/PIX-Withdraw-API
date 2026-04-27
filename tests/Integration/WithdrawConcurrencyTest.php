<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\DTO\WithdrawRequestData;
use Swoole\Coroutine\Channel;
use Tests\TestCase;

final class WithdrawConcurrencyTest extends TestCase
{
    public function test_two_simultaneous_immediate_withdraws_do_not_generate_negative_balance(): void
    {
        if (! extension_loaded('swoole')) {
            $this->markTestSkipped('Swoole is required for the concurrency test.');
        }

        $accountId = $this->createAccount('150.75');
        $statusChannel = new Channel(2);
        $statuses = [];

        \Swoole\Coroutine\run(function () use ($accountId, $statusChannel, &$statuses): void {
            $request = new WithdrawRequestData(
                method: 'PIX',
                pixType: 'email',
                pixKey: 'fulano@email.com',
                amount: '150.75',
                schedule: null,
            );

            \Swoole\Coroutine::create(function () use ($accountId, $request, $statusChannel): void {
                $statusChannel->push($this->service()->withdraw($accountId, $request)->httpStatus);
            });

            \Swoole\Coroutine::create(function () use ($accountId, $request, $statusChannel): void {
                $statusChannel->push($this->service()->withdraw($accountId, $request)->httpStatus);
            });

            \Swoole\Coroutine::create(function () use ($statusChannel, &$statuses): void {
                $statuses[] = $statusChannel->pop();
                $statuses[] = $statusChannel->pop();
            });
        });

        $this->assertContains(201, $statuses);
        $this->assertContains(422, $statuses);
        $this->assertSame('0.00', $this->db()->table('account')->where('id', $accountId)->value('balance'));
        $this->assertCount(1, $this->mailhogMessages());
    }
}
