<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Money;
use Hyperf\Database\ConnectionInterface;
use Hyperf\Database\ConnectionResolverInterface;

final class AccountRepository
{
    public function __construct(private readonly ConnectionResolverInterface $resolver)
    {
    }

    public function findById(string $accountId, bool $forUpdate = false): ?array
    {
        $query = $this->db()->table('account')->where('id', $accountId)->limit(1);

        if ($forUpdate) {
            $query->lockForUpdate();
        }

        $account = $query->first();

        return $account === null ? null : (array) $account;
    }

    public function updateBalance(string $accountId, Money $balance): void
    {
        $this->db()->table('account')
            ->where('id', $accountId)
            ->update([
                'balance' => $balance->toString(),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
    }

    private function db(): ConnectionInterface
    {
        return $this->resolver->connection();
    }
}
