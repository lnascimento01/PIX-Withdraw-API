<?php

declare(strict_types=1);

namespace Tests;

use App\Repository\WithdrawRepository;
use App\Service\WithdrawApplicationService;
use App\Service\WithdrawRequestValidator;
use Hyperf\Context\ApplicationContext;
use Hyperf\Database\ConnectionInterface;
use Hyperf\Database\ConnectionResolverInterface;
use Hyperf\Stringable\Str;
use RuntimeException;
use PHPUnit\Framework\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->truncateDatabase();
        $this->clearMailhog();
    }

    protected function db(): ConnectionInterface
    {
        return ApplicationContext::getContainer()->get(ConnectionResolverInterface::class)->connection();
    }

    protected function service(): WithdrawApplicationService
    {
        return ApplicationContext::getContainer()->get(WithdrawApplicationService::class);
    }

    protected function validator(): WithdrawRequestValidator
    {
        return ApplicationContext::getContainer()->get(WithdrawRequestValidator::class);
    }

    protected function withdrawRepository(): WithdrawRepository
    {
        return ApplicationContext::getContainer()->get(WithdrawRepository::class);
    }

    protected function createAccount(string $balance = '1000.00', ?string $accountId = null): string
    {
        $accountId ??= (string) Str::uuid();

        $this->db()->table('account')->insert([
            'id' => $accountId,
            'name' => 'Conta de Teste',
            'balance' => $balance,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $accountId;
    }

    protected function createScheduledWithdrawRecord(
        string $accountId,
        string $amount,
        string $scheduledFor,
        string $method = 'PIX',
        string $pixType = 'email',
        string $pixKey = 'fulano@email.com',
    ): string {
        $request = new \App\DTO\WithdrawRequestData(
            method: $method,
            pixType: $pixType,
            pixKey: $pixKey,
            amount: $amount,
            schedule: null,
        );

        $withdrawId = $this->withdrawRepository()->createWithdraw(
            accountId: $accountId,
            request: $request,
            scheduled: true,
            scheduledFor: $scheduledFor,
            done: false,
            error: false,
            errorReason: null,
            processedAt: null,
        );

        $this->withdrawRepository()->createWithdrawPix($withdrawId, $pixType, $pixKey);

        return $withdrawId;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function mailhogMessages(): array
    {
        $json = @file_get_contents('http://mailhog:8025/api/v2/messages');

        if ($json === false) {
            throw new RuntimeException('Unable to read messages from Mailhog.');
        }

        $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        return $payload['items'] ?? [];
    }

    protected function clearMailhog(): void
    {
        @file_get_contents('http://mailhog:8025/api/v1/messages', false, stream_context_create([
            'http' => [
                'method' => 'DELETE',
                'ignore_errors' => true,
            ],
        ]));
    }

    private function truncateDatabase(): void
    {
        $db = ApplicationContext::getContainer()->get(ConnectionResolverInterface::class)->connection();

        $db->statement('SET FOREIGN_KEY_CHECKS=0');
        $db->statement('TRUNCATE TABLE account_withdraw_pix');
        $db->statement('TRUNCATE TABLE account_withdraw');
        $db->statement('TRUNCATE TABLE account');
        $db->statement('SET FOREIGN_KEY_CHECKS=1');
    }
}
