<?php

namespace App\Service\Validator;

use App\Service\RequestCheckerService;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * BookingValidator - Валідатор для бронювання.
 */
class BookingValidator
{
    private RequestCheckerService $checker;

    public function __construct(RequestCheckerService $checker)
    {
        $this->checker = $checker;
    }

    public function validate(array $data): array
    {
        $constraints = [
            // Student ID (required int)
            'student' => [
                new Assert\NotBlank(['message' => 'ID студента є обов\'язковим.']),
                new Assert\Type('int'),
                new Assert\Positive(),
            ],

            // Room ID (required int)
            'room' => [
                new Assert\NotBlank(['message' => 'ID кімнати є обов\'язковим.']),
                new Assert\Type('int'),
                new Assert\Positive(),
            ],

            // Check-in date (required date/datetime string)
            'check_in' => [
                new Assert\NotBlank(['message' => 'Дата заїзду (check_in) є обов\'язковою.']),
                // Використовуємо Date для перевірки формату дати (наприклад, YYYY-MM-DD) або DateTime
                new Assert\DateTime(['message' => 'check_in має бути дійсною датою/часом.']),
            ],

            // Check-out date (required date/datetime string, must be after check_in)
            'check_out' => [
                new Assert\NotBlank(['message' => 'Дата виїзду (check_out) є обов\'язковою.']),
                new Assert\DateTime(['message' => 'check_out має бути дійсною датою/часом.']),
                // Перевірка, що check_out пізніше, ніж check_in (якщо обидва поля присутні)
                new Assert\Expression([
                    'expression' => 'this.check_out > this.check_in',
                    'message' => 'Дата виїзду має бути пізнішою за дату заїзду.',
                    'values' => $data // Передаємо дані для порівняння
                ])
            ],

            // Status (optional string)
            'status' => new Assert\Optional([
                new Assert\Type('string'),
                new Assert\Choice([
                    'choices' => ['pending', 'confirmed', 'cancelled', 'completed'],
                    'message' => 'Недійсний статус бронювання.',
                ]),
            ]),
        ];

        $this->checker->validateRequestDataByConstraints($data, $constraints);

        return $data;
    }
}