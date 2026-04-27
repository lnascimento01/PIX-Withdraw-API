<?php

declare(strict_types=1);

namespace App\Repository;

use App\DTO\WithdrawRequestData;
use Hyperf\Database\ConnectionInterface;
use Hyperf\Database\ConnectionResolverInterface;
use Hyperf\Stringable\Str;

final class WithdrawRepository
{
    public function __construct(private readonly ConnectionResolverInterface $resolver)
    {
    }

    public function createWithdraw(
        string $accountId,
        WithdrawRequestData $request,
        bool $scheduled,
        ?string $scheduledFor,
        bool $done,
        bool $error,
        ?string $errorReason,
        ?string $processedAt,
    ): string {
        $withdrawId = (string) Str::uuid();

        $this->db()->table('account_withdraw')->insert([
            'id' => $withdrawId,
            'account_id' => $accountId,
            'method' => $request->method,
            'amount' => $request->amount,
            'scheduled' => $scheduled ? 1 : 0,
            'scheduled_for' => $scheduledFor,
            'done' => $done ? 1 : 0,
            'error' => $error ? 1 : 0,
            'error_reason' => $errorReason,
            'processed_at' => $processedAt,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $withdrawId;
    }

    public function createWithdrawPix(string $withdrawId, string $type, string $key): void
    {
        $this->db()->table('account_withdraw_pix')->insert([
            'account_withdraw_id' => $withdrawId,
            'type' => $type,
            'key' => $key,
        ]);
    }

    public function findNextScheduledForUpdate(string $now): ?array
    {
        $row = $this->db()->table('account_withdraw as aw')
            ->join('account_withdraw_pix as awp', 'awp.account_withdraw_id', '=', 'aw.id')
            ->select([
                'aw.id',
                'aw.account_id',
                'aw.method',
                'aw.amount',
                'aw.scheduled',
                'aw.scheduled_for',
                'aw.done',
                'aw.error',
                'aw.error_reason',
                'aw.processed_at',
                'awp.type as pix_type',
                'awp.key as pix_key',
            ])
            ->where('aw.scheduled', 1)
            ->where('aw.done', 0)
            ->where('aw.error', 0)
            ->where('aw.scheduled_for', '<=', $now)
            ->orderBy('aw.scheduled_for')
            ->orderBy('aw.id')
            ->limit(1)
            ->lock('for update skip locked')
            ->first();

        return $row === null ? null : (array) $row;
    }

    public function markDone(string $withdrawId, string $processedAt): void
    {
        $this->db()->table('account_withdraw')
            ->where('id', $withdrawId)
            ->update([
                'done' => 1,
                'error' => 0,
                'error_reason' => null,
                'processed_at' => $processedAt,
                'updated_at' => $processedAt,
            ]);
    }

    public function markError(string $withdrawId, string $reason, string $processedAt): void
    {
        $this->db()->table('account_withdraw')
            ->where('id', $withdrawId)
            ->update([
                'done' => 0,
                'error' => 1,
                'error_reason' => $reason,
                'processed_at' => $processedAt,
                'updated_at' => $processedAt,
            ]);
    }

    public function findById(string $withdrawId): ?array
    {
        $row = $this->db()->table('account_withdraw as aw')
            ->join('account_withdraw_pix as awp', 'awp.account_withdraw_id', '=', 'aw.id')
            ->select([
                'aw.id',
                'aw.account_id',
                'aw.method',
                'aw.amount',
                'aw.scheduled',
                'aw.scheduled_for',
                'aw.done',
                'aw.error',
                'aw.error_reason',
                'aw.processed_at',
                'awp.type as pix_type',
                'awp.key as pix_key',
            ])
            ->where('aw.id', $withdrawId)
            ->first();

        return $row === null ? null : (array) $row;
    }

    private function db(): ConnectionInterface
    {
        return $this->resolver->connection();
    }
}
