<?php

declare(strict_types=1);

namespace Swoole;

final class Coroutine
{
    public static function run(callable $fn): void
    {
    }

    public static function create(callable $fn): void
    {
    }

    public static function sleep(float $seconds): void
    {
    }
}

namespace Swoole\Coroutine;

function run(callable $fn): void
{
}

function create(callable $fn): void
{
}

function sleep(float $seconds): void
{
}

final class Channel
{
    public function __construct(int $capacity = 1)
    {
    }

    public function push(mixed $data): bool
    {
        return true;
    }

    public function pop(float $timeout = -1): mixed
    {
        return null;
    }
}
