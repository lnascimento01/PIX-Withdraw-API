<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\WithdrawRequestData;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Hyperf\Validation\Contract\ValidatorFactoryInterface;
use Hyperf\Validation\ValidationException;

final class WithdrawRequestValidator
{
    public function __construct(private readonly ValidatorFactoryInterface $validatorFactory)
    {
    }

    public function validate(array $payload): WithdrawRequestData
    {
        $validator = $this->validatorFactory->make(
            $payload,
            [
                'method' => ['required', 'string', 'in:PIX'],
                'pix' => ['required', 'array'],
                'pix.type' => ['required', 'string', 'in:email'],
                'pix.key' => ['required', 'email'],
                'amount' => ['required', 'numeric', 'regex:/^\d+(\.\d{1,2})?$/', 'gt:0'],
                'schedule' => ['nullable', 'date_format:Y-m-d H:i'],
            ],
            [
                'method.required' => 'O campo method é obrigatório.',
                'method.in' => 'Hoje só existe saque via PIX.',
                'pix.required' => 'O campo pix é obrigatório.',
                'pix.array' => 'O campo pix deve ser um objeto.',
                'pix.type.required' => 'O campo pix.type é obrigatório.',
                'pix.type.in' => 'Hoje somente pix.type=email é aceito.',
                'pix.key.required' => 'O campo pix.key é obrigatório.',
                'pix.key.email' => 'O campo pix.key deve ser um email válido.',
                'amount.required' => 'O campo amount é obrigatório.',
                'amount.numeric' => 'O campo amount deve ser numérico.',
                'amount.regex' => 'O campo amount deve ter no máximo duas casas decimais.',
                'amount.gt' => 'O campo amount deve ser maior que zero.',
                'schedule.date_format' => 'O campo schedule deve seguir o formato Y-m-d H:i.',
            ],
        );

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $data = $validator->validated();

        return new WithdrawRequestData(
            method: strtoupper((string) $data['method']),
            pixType: strtolower((string) $data['pix']['type']),
            pixKey: (string) $data['pix']['key'],
            amount: $this->normalizeAmount($data['amount']),
            schedule: isset($data['schedule']) && $data['schedule'] !== null ? (string) $data['schedule'] : null,
        );
    }

    private function normalizeAmount(mixed $amount): string
    {
        return BigDecimal::of((string) $amount)->toScale(2, RoundingMode::DOWN)->__toString();
    }
}
