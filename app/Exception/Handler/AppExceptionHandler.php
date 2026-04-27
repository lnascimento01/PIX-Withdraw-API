<?php

declare(strict_types=1);

namespace App\Exception\Handler;

use App\Exception\BusinessException;
use App\Support\RequestContext;
use Hyperf\Codec\Json;
use Hyperf\ExceptionHandler\ExceptionHandler;
use Hyperf\HttpMessage\Stream\SwooleStream;
use Hyperf\Validation\ValidationException;
use Psr\Log\LoggerInterface;
use Swow\Psr7\Message\ResponsePlusInterface;
use Throwable;

final class AppExceptionHandler extends ExceptionHandler
{
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public function handle(Throwable $throwable, ResponsePlusInterface $response)
    {
        if ($throwable instanceof ValidationException) {
            $this->stopPropagation();

            return $response
                ->withStatus($throwable->status)
                ->withHeader('Content-Type', 'application/json')
                ->withBody(new SwooleStream(Json::encode([
                    'message' => $throwable->getMessage(),
                    'errors' => $throwable->errors(),
                    'request_id' => RequestContext::id(),
                ])));
        }

        if ($throwable instanceof BusinessException) {
            $this->stopPropagation();

            return $response
                ->withStatus($throwable->statusCode)
                ->withHeader('Content-Type', 'application/json')
                ->withBody(new SwooleStream(Json::encode([
                    'message' => $throwable->getMessage(),
                    'errors' => $throwable->errors,
                    'request_id' => RequestContext::id(),
                ])));
        }

        $this->logger->error('Unhandled exception', [
            'request_id' => RequestContext::id(),
            'exception' => $throwable::class,
            'message' => $throwable->getMessage(),
        ]);

        $this->stopPropagation();

        return $response
            ->withStatus(500)
            ->withHeader('Content-Type', 'application/json')
            ->withBody(new SwooleStream(Json::encode([
                'message' => 'Internal server error',
                'request_id' => RequestContext::id(),
            ])));
    }

    public function isValid(Throwable $throwable): bool
    {
        return true;
    }
}
