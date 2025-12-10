<?php

namespace App\Service\Validator;

use App\Service\RequestCheckerService;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * RoomValidator - Спеціалізований валідатор для сутності Кімната.
 * Забезпечує перевірку обов'язкових та необов'язкових полів.
 */
class RoomValidator
{
    private RequestCheckerService $checker;

    // Інжектуємо новий RequestCheckerService
    public function __construct(RequestCheckerService $checker)
    {
        $this->checker = $checker;
    }

    /**
     * Валідує вхідні дані для створення або оновлення кімнати.
     *
     * @param array $data Дані запиту
     * @return array Повертає вхідні дані
     * @throws \Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException Якщо валідація не пройдена.
     */
    public function validate(array $data): array
    {
        // Використовуємо Symfony Constraints для визначення правил
        $constraints = [
            // dormitory: обов'язковий ID гуртожитку (ціле, позитивне)
            'dormitory' => [
                new Assert\NotBlank(['message' => 'ID гуртожитку є обов\'язковим.']),
                new Assert\Type('int'),
                new Assert\Positive(),
            ],

            // room_number: обов'язковий ідентифікатор кімнати (може бути рядком, наприклад, "101A")
            'room_number' => [
                new Assert\NotBlank(['message' => 'Номер кімнати є обов\'язковим.']),
                new Assert\Type('string'),
                new Assert\Length(['min' => 1, 'max' => 10]),
            ],

            // type: обов'язковий тип кімнати (наприклад, "standard", "lux", "family")
            'type' => [
                new Assert\NotBlank(['message' => 'Тип кімнати є обов\'язковим.']),
                new Assert\Type('string'),
                new Assert\Choice([
                    'choices' => ['standard', 'lux', 'family', 'vip', 'double'], // Приклад можливих значень
                    'message' => 'Недійсне значення типу кімнати.',
                ]),
            ],

            // price: необов'язковий, але якщо є, то має бути числом (float або int)
            'price' => [
                new Assert\Optional([
                    new Assert\Type(['type' => ['float', 'numeric']]),
                    new Assert\PositiveOrZero(['message' => 'Ціна не може бути від\'ємною.']),
                ]),
            ],

            // capacity: необов'язковий, але якщо є, то має бути цілим числом
            'capacity' => [
                new Assert\Optional([
                    new Assert\Type('int'),
                    new Assert\GreaterThanOrEqual(1, ['message' => 'Місткість має бути не менше 1.']),
                ]),
            ],
        ];

        // Делегуємо перевірку RequestCheckerService
        $this->checker->validateRequestDataByConstraints($data, $constraints);

        return $data;
    }
}