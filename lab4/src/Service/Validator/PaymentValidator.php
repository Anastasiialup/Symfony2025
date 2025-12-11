<?php

namespace App\Service\Validator;

use App\Service\RequestCheckerService;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * PaymentValidator - Валідатор для платежів.
 */
class PaymentValidator
{
    private RequestCheckerService $checker;

    public function __construct(RequestCheckerService $checker)
    {
        $this->checker = $checker;
    }

    public function validate(array $data): array
    {
        $constraints = [
            // Booking ID (required int)
            'booking' => [
                new Assert\NotBlank(['message' => 'ID бронювання є обов\'язковим.']),
                new Assert\Type('int'),
                new Assert\Positive(),
            ],

            // Amount (required float/numeric, must be positive)
            'amount' => [
                new Assert\NotBlank(['message' => 'Сума платежу є обов\'язковою.']),
                new Assert\Type(['type' => ['float', 'numeric'], 'message' => 'Сума має бути числом.']),
                new Assert\GreaterThan(0, ['message' => 'Сума платежу має бути більшою за нуль.']),
            ],

            // Method (optional string, restrict to known methods if possible)
            'method' => new Assert\Optional([
                new Assert\Type('string'),
                new Assert\Choice([
                    'choices' => ['card', 'cash', 'transfer'],
                    'message' => 'Недійсний метод оплати. Дозволено: card, cash, transfer.',
                ]),
            ]),

            // Paid At (optional datetime string)
            'paid_at' => new Assert\Optional([
                new Assert\Type('string'), // Перевіряємо, що це рядок
                new Assert\DateTime(['message' => 'Поле paid_at має бути дійсною датою/часом.']),
            ]),
        ];

        $this->checker->validateRequestDataByConstraints($data, $constraints);

        return $data;
    }
}