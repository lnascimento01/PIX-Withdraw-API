<?php

declare(strict_types=1);

namespace App\Support;

use Hyperf\Context\Context;

final class RequestContext
{
    public const KEY = 'request_id';

    public static function id(): string
    {
        return (string) (Context::get(self::KEY) ?? 'unknown');
    }

    public static function set(string $requestId): void
    {
        Context::set(self::KEY, $requestId);
    }
}
