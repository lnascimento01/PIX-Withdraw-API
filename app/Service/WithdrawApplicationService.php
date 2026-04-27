<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\WithdrawRequestData;
use App\DTO\WithdrawResultData;
use App\Domain\Money;
use App\Exception\BusinessException;
use App\Repository\AccountRepository;
use App\Repository\WithdrawRepository;
use App\Support\RequestContext;
use DateTimeImmutable;
use DateTimeZone;
use Hyperf\Database\ConnectionInterface;
use Hyperf\Database\ConnectionResolverInterface;
use Hyperf\Stringable\Str;
use Psr\Log\LoggerInterface;
use Throwable;
use function Hyperf\Support\env;

final class WithdrawApplicationService
{
    public function __construct(
        private readonly ConnectionResolverInterface $resolver,
        private readonly AccountRepository $accountRepository,
        private readonly WithdrawRepository $withdrawRepository,
        private readonly WithdrawMethodHandlerResolver $handlerResolver,
        private readonly WithdrawMailerInterface $mailer,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function withdraw(string $accountId, WithdrawRequestData $request): WithdrawResultData
    {
        $this->logger->info('Withdraw request received', [
            'request_id' => RequestContext::id(),
            'account_id' => $accountId,
            'method' => $request->method,
            'amount' => $request->amount,
            'schedule' => $request->schedule,
        ]);

        if ($request->schedule !== null) {
            return $this->scheduleWithdraw($accountId, $request);
        }

        return $this->withdrawImmediate($accountId, $request);
    }

    public function processDueScheduledWithdraws(): int
    {
        $runId = 'cron-' . (string) Str::uuid();
        $previousRequestId = RequestContext::id();
        RequestContext::set($runId);

        $this->logger->info('Scheduled withdraw cron started', [
            'request_id' => $runId,
        ]);

        $processed = 0;

        try {
            while (true) {
                $handled = false;
                $emailPayload = null;

                $this->db()->transaction(function () use (&$handled, &$processed, &$emailPayload): void {
                    $now = date('Y-m-d H:i:s');
                    $row = $this->withdrawRepository->findNextScheduledForUpdate($now);

                    if ($row === null) {
                        return;
                    }

                    $handled = true;
                    ++$processed;

                    $handler = $this->handlerResolver->resolve((string) $row['method']);
                    $processedAt = date('Y-m-d H:i:s');

                    $account = $this->accountRepository->findById((string) $row['account_id'], true);
                    if ($account === null) {
                        $this->withdrawRepository->markError((string) $row['id'], 'Conta não encontrada.', $processedAt);
                        $this->logger->warning('Scheduled withdraw failed: account not found', [
                            'request_id' => RequestContext::id(),
                            'withdraw_id' => $row['id'],
                            'account_id' => $row['account_id'],
                        ]);

                        return;
                    }

                    $amount = Money::fromMixed($row['amount']);
                    $balance = Money::fromMixed($account['balance']);

                    if ($balance->isGreaterThanOrEqualTo($amount) === false) {
                        $this->withdrawRepository->markError((string) $row['id'], 'Saldo insuficiente.', $processedAt);
                        $this->logger->warning('Scheduled withdraw failed: insufficient balance', [
                            'request_id' => RequestContext::id(),
                            'withdraw_id' => $row['id'],
                            'account_id' => $row['account_id'],
                            'balance' => $balance->toString(),
                            'amount' => $amount->toString(),
                        ]);

                        return;
                    }

                    $newBalance = $balance->minus($amount);
                    $this->accountRepository->updateBalance((string) $row['account_id'], $newBalance);
                    $this->withdrawRepository->markDone((string) $row['id'], $processedAt);

                    $this->logger->info('Scheduled withdraw completed', [
                        'request_id' => RequestContext::id(),
                        'withdraw_id' => $row['id'],
                        'account_id' => $row['account_id'],
                        'amount' => $amount->toString(),
                    ]);

                    $emailPayload = [
                        'recipient' => $handler->recipientEmail(new WithdrawRequestData(
                            method: (string) $row['method'],
                            pixType: (string) $row['pix_type'],
                            pixKey: (string) $row['pix_key'],
                            amount: $amount->toString(),
                            schedule: null,
                        )),
                        'processed_at' => $processedAt,
                        'amount' => $amount->toString(),
                        'pix_type' => (string) $row['pix_type'],
                        'pix_key' => (string) $row['pix_key'],
                    ];
                });

                if (! $handled) {
                    break;
                }

                if ($emailPayload !== null) {
                    $this->sendWithdrawEmail(
                        (string) $emailPayload['recipient'],
                        (string) $emailPayload['processed_at'],
                        (string) $emailPayload['amount'],
                        (string) $emailPayload['pix_type'],
                        (string) $emailPayload['pix_key'],
                    );
                }
            }
        } finally {
            RequestContext::set($previousRequestId);
        }

        $this->logger->info('Scheduled withdraw cron finished', [
            'request_id' => $runId,
            'processed' => $processed,
        ]);

        return $processed;
    }

    private function scheduleWithdraw(string $accountId, WithdrawRequestData $request): WithdrawResultData
    {
        $scheduledAt = $this->parseSchedule($request->schedule);

        if ($scheduledAt < new DateTimeImmutable('now', $scheduledAt->getTimezone())) {
            throw new BusinessException('Não é permitido agendar saque para o passado.', 422);
        }

        $account = $this->accountRepository->findById($accountId);
        if ($account === null) {
            throw new BusinessException('Conta não encontrada.', 404);
        }

        $handler = $this->handlerResolver->resolve($request->method);
        $withdrawId = null;

        $this->db()->transaction(function () use ($accountId, $request, $handler, $scheduledAt, &$withdrawId): void {
            $withdrawId = $this->withdrawRepository->createWithdraw(
                accountId: $accountId,
                request: $request,
                scheduled: true,
                scheduledFor: $scheduledAt->format('Y-m-d H:i:s'),
                done: false,
                error: false,
                errorReason: null,
                processedAt: null,
            );

            $handler->persistDetails($withdrawId, $request);
        });

        $this->logger->info('Withdraw scheduled', [
            'request_id' => RequestContext::id(),
            'withdraw_id' => $withdrawId,
            'account_id' => $accountId,
            'scheduled_for' => $scheduledAt->format('Y-m-d H:i:s'),
            'amount' => $request->amount,
        ]);

        return new WithdrawResultData(
            withdrawId: (string) $withdrawId,
            accountId: $accountId,
            method: $request->method,
            amount: $request->amount,
            scheduled: true,
            scheduledFor: $scheduledAt->format('Y-m-d H:i:s'),
            done: false,
            error: false,
            errorReason: null,
            processedAt: null,
            httpStatus: 202,
            message: 'Saque agendado com sucesso.',
        );
    }

    private function withdrawImmediate(string $accountId, WithdrawRequestData $request): WithdrawResultData
    {
        $handler = $this->handlerResolver->resolve($request->method);
        $result = null;
        $emailPayload = null;

        $this->db()->transaction(function () use ($accountId, $request, $handler, &$result, &$emailPayload): void {
            $account = $this->accountRepository->findById($accountId, true);
            if ($account === null) {
                throw new BusinessException('Conta não encontrada.', 404);
            }

            $amount = Money::fromMixed($request->amount);
            $balance = Money::fromMixed($account['balance']);
            $processedAt = date('Y-m-d H:i:s');

            if ($balance->isGreaterThanOrEqualTo($amount) === false) {
                $withdrawId = $this->withdrawRepository->createWithdraw(
                    accountId: $accountId,
                    request: $request,
                    scheduled: false,
                    scheduledFor: null,
                    done: false,
                    error: true,
                    errorReason: 'Saldo insuficiente.',
                    processedAt: $processedAt,
                );

                $handler->persistDetails($withdrawId, $request);

                $this->logger->warning('Immediate withdraw rejected: insufficient balance', [
                    'request_id' => RequestContext::id(),
                    'withdraw_id' => $withdrawId,
                    'account_id' => $accountId,
                    'balance' => $balance->toString(),
                    'amount' => $amount->toString(),
                ]);

                $result = new WithdrawResultData(
                    withdrawId: $withdrawId,
                    accountId: $accountId,
                    method: $request->method,
                    amount: $request->amount,
                    scheduled: false,
                    scheduledFor: null,
                    done: false,
                    error: true,
                    errorReason: 'Saldo insuficiente.',
                    processedAt: $processedAt,
                    httpStatus: 422,
                    message: 'Saldo insuficiente para realizar o saque.',
                );

                return;
            }

            $newBalance = $balance->minus($amount);
            $withdrawId = $this->withdrawRepository->createWithdraw(
                accountId: $accountId,
                request: $request,
                scheduled: false,
                scheduledFor: null,
                done: true,
                error: false,
                errorReason: null,
                processedAt: $processedAt,
            );

            $handler->persistDetails($withdrawId, $request);
            $this->accountRepository->updateBalance($accountId, $newBalance);

            $this->logger->info('Immediate withdraw completed', [
                'request_id' => RequestContext::id(),
                'withdraw_id' => $withdrawId,
                'account_id' => $accountId,
                'amount' => $amount->toString(),
                'new_balance' => $newBalance->toString(),
            ]);

            $result = new WithdrawResultData(
                withdrawId: $withdrawId,
                accountId: $accountId,
                method: $request->method,
                amount: $request->amount,
                scheduled: false,
                scheduledFor: null,
                done: true,
                error: false,
                errorReason: null,
                processedAt: $processedAt,
                httpStatus: 201,
                message: 'Saque realizado com sucesso.',
            );

            $emailPayload = [
                'recipient' => $handler->recipientEmail($request),
                'processed_at' => $processedAt,
                'amount' => $amount->toString(),
                'pix_type' => $request->pixType,
                'pix_key' => $request->pixKey,
            ];
        });

        if ($result !== null && $result->done) {
            $this->sendWithdrawEmail(
                (string) $emailPayload['recipient'],
                (string) $emailPayload['processed_at'],
                (string) $emailPayload['amount'],
                (string) $emailPayload['pix_type'],
                (string) $emailPayload['pix_key'],
            );
        }

        return $result;
    }

    private function sendWithdrawEmail(
        string $recipientEmail,
        string $processedAt,
        string $amount,
        string $pixType,
        string $pixKey,
    ): void {
        try {
            $this->mailer->sendWithdrawNotification(
                recipientEmail: $recipientEmail,
                processedAt: $processedAt,
                amount: $amount,
                pixType: $pixType,
                pixKey: $pixKey,
            );
        } catch (Throwable $throwable) {
            $this->logger->error('Failed to send withdraw email', [
                'request_id' => RequestContext::id(),
                'recipient_email' => $recipientEmail,
                'message' => $throwable->getMessage(),
            ]);
        }
    }

    private function parseSchedule(?string $schedule): DateTimeImmutable
    {
        if ($schedule === null) {
            throw new BusinessException('Schedule inválido.', 422);
        }

        $timezone = new DateTimeZone((string) env('APP_TIMEZONE', 'America/Sao_Paulo'));
        $date = DateTimeImmutable::createFromFormat('Y-m-d H:i', $schedule, $timezone);

        if ($date === false) {
            throw new BusinessException('Schedule inválido.', 422);
        }

        return $date->setTime((int) $date->format('H'), (int) $date->format('i'), 0);
    }

    private function db(): ConnectionInterface
    {
        return $this->resolver->connection();
    }
}
