<?php

declare(strict_types=1);

use Hyperf\Context\ApplicationContext;
use Hyperf\Database\ConnectionInterface;
use Hyperf\Database\ConnectionResolverInterface;
use Hyperf\Database\Seeders\Seeder;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /** @var ConnectionResolverInterface $resolver */
        $resolver = ApplicationContext::getContainer()->get(ConnectionResolverInterface::class);
        $db = $resolver->connection();

        $db->table('account')->insertOrIgnore([
            'id' => '11111111-1111-1111-1111-111111111111',
            'name' => 'Conta Demo',
            'balance' => '1000.00',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
