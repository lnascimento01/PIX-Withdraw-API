<?php

declare(strict_types=1);

namespace App\Domain;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

final class Money
{
    private function __construct(private readonly BigDecimal $value)
    {
    }

    public static function fromMixed(mixed $value): self
    {
        if (is_int($value)) {
            $value = (string) $value;
        } elseif (is_float($value)) {
            $value = (string) $value;
        }

        if (! is_string($value) || ! preg_match('/^\d+(\.\d{1,2})?$/', $value)) {
            throw new InvalidArgumentException('Invalid money value.');
        }

        return new self(BigDecimal::of($value)->toScale(2, RoundingMode::DOWN));
    }

    public static function zero(): self
    {
        return new self(BigDecimal::zero()->toScale(2));
    }

    public function toString(): string
    {
        return $this->value->__toString();
    }

    public function isGreaterThan(self $other): bool
    {
        return $this->value->isGreaterThan($other->value);
    }

    public function isGreaterThanOrEqualTo(self $other): bool
    {
        return $this->value->isGreaterThanOrEqualTo($other->value);
    }

    public function isLessThanOrEqualTo(self $other): bool
    {
        return $this->value->isLessThanOrEqualTo($other->value);
    }

    public function minus(self $other): self
    {
        return new self($this->value->minus($other->value)->toScale(2, RoundingMode::DOWN));
    }
}
