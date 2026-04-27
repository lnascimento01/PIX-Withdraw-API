<?php

declare(strict_types=1);

namespace Tests\Feature;

use Hyperf\Validation\ValidationException;
use Tests\TestCase;

final class WithdrawRequestValidatorTest extends TestCase
{
    public function test_invalid_method_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        $this->validator()->validate([
            'method' => 'TED',
            'pix' => [
                'type' => 'email',
                'key' => 'fulano@email.com',
            ],
            'amount' => 150.75,
            'schedule' => null,
        ]);
    }

    public function test_invalid_pix_type_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        $this->validator()->validate([
            'method' => 'PIX',
            'pix' => [
                'type' => 'phone',
                'key' => 'fulano@email.com',
            ],
            'amount' => 150.75,
            'schedule' => null,
        ]);
    }

    public function test_invalid_pix_email_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        $this->validator()->validate([
            'method' => 'PIX',
            'pix' => [
                'type' => 'email',
                'key' => 'not-an-email',
            ],
            'amount' => 150.75,
            'schedule' => null,
        ]);
    }
}
