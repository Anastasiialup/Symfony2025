<?php

namespace App\Service\Validator;

use App\Service\RequestCheckerService;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * StudentValidator - Спеціалізований валідатор для сутності Студент.
 * Використовує RequestCheckerService для виконання валідації за допомогою Symfony Constraints.
 */
class StudentValidator
{
    private RequestCheckerService $checker;

    // 1. Інжектуємо новий RequestCheckerService
    public function __construct(RequestCheckerService $checker)
    {
        $this->checker = $checker;
    }

    /**
     * Валідує дані студента.
     * * @param array $data Дані запиту
     * @return array Повертає очищені дані (якщо потрібно), або void.
     * @throws \Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException Якщо валідація не пройдена.
     */
    public function validate(array $data): array
    {
        // 2. Використовуємо Symfony Constraints
        $constraints = [
            // 'required' тепер замінюється на Assert\NotBlank()
            'first_name' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(['min' => 2, 'max' => 50])],
            'last_name' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(['min' => 2, 'max' => 50])],
            'email' => [
                new Assert\NotBlank(),
                new Assert\Email(),
                // Тут можна додати Assert\UniqueEntity, якщо валідація проводиться на рівні бази
            ],
            // 'required' => false тепер замінюється на Assert\Optional()
            'phone' => [new Assert\Optional([new Assert\Type('string'), new Assert\Length(['max' => 20])])],

            // Приклад для цілого числа (наприклад, ID гуртожитку)
            'dormitory_id' => [new Assert\NotBlank(), new Assert\Type('int'), new Assert\Positive()],
        ];

        // 3. Делегуємо перевірку RequestCheckerService
        // Це автоматично кине виняток, якщо є помилки.
        $this->checker->validateRequestDataByConstraints($data, $constraints);

        // Повертаємо дані. Це може бути корисно, якщо RequestCheckerService
        // також виконує нормалізацію (наприклад, видаляє зайві поля).
        return $data;
    }
}