<?php

namespace App\Service\Validator;

use App\Service\RequestCheckerService;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * StaffValidator - Спеціалізований валідатор для сутності Співробітник.
 * Забезпечує перевірку обов'язкових полів та їх форматів.
 */
class StaffValidator
{
    private RequestCheckerService $checker;

    // Інжектуємо новий RequestCheckerService
    public function __construct(RequestCheckerService $checker)
    {
        $this->checker = $checker;
    }

    /**
     * Валідує вхідні дані для створення або оновлення співробітника.
     *
     * @param array $data Дані запиту
     * @return array Повертає вхідні дані
     * @throws \Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException Якщо валідація не пройдена.
     */
    public function validate(array $data): array
    {
        // Використовуємо Symfony Constraints для визначення правил
        $constraints = [
            // 'dormitory' має бути обов'язковим цілим числом, що посилається на ID гуртожитку
            'dormitory' => [
                new Assert\NotBlank(['message' => 'ID гуртожитку є обов\'язковим.']),
                new Assert\Type('int'),
                new Assert\Positive(),
            ],

            // 'firstName' та 'lastName' - обов'язкові рядки з обмеженням довжини
            'firstName' => [
                new Assert\NotBlank(['message' => 'Ім\'я є обов\'язковим.']),
                new Assert\Type('string'),
                new Assert\Length(['min' => 2, 'max' => 100]),
            ],
            'lastName' => [
                new Assert\NotBlank(['message' => 'Прізвище є обов\'язковим.']),
                new Assert\Type('string'),
                new Assert\Length(['min' => 2, 'max' => 100]),
            ],

            // 'role', 'email' та 'phone' - необов'язкові, тому використовуємо Assert\Optional()
            'role' => [
                new Assert\Optional([
                    new Assert\Type('string'),
                    new Assert\Length(['max' => 50]),
                ]),
            ],
            'email' => [
                new Assert\Optional([
                    new Assert\Email(['message' => 'Некоректний формат електронної пошти.']),
                ]),
            ],
            'phone' => [
                new Assert\Optional([
                    new Assert\Type('string'),
                    new Assert\Length(['max' => 20]),
                ]),
            ],
        ];

        // Делегуємо перевірку RequestCheckerService.
        // Він автоматично кине виняток 422, якщо є помилки.
        $this->checker->validateRequestDataByConstraints($data, $constraints);

        return $data;
    }
}