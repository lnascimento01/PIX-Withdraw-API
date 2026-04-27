<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Support\RequestContext;
use Closure;
use Hyperf\Context\Context;
use Hyperf\Stringable\Str;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class RequestIdMiddleware
{
    public function process(ServerRequestInterface $request, Closure $next): ResponseInterface
    {
        $requestId = $request->getHeaderLine('X-Request-Id');
        $requestId = $requestId !== '' ? $requestId : (string) Str::uuid();

        Context::set(RequestContext::KEY, $requestId);

        $response = $next($request);

        return $response->withHeader('X-Request-Id', $requestId);
    }
}
