<?php

namespace App\Service\Validator;

use App\Service\RequestCheckerService;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * DormitoryValidator - Валідатор для гуртожитків.
 */
class DormitoryValidator
{
    private RequestCheckerService $checker;

    public function __construct(RequestCheckerService $checker)
    {
        $this->checker = $checker;
    }

    public function validate(array $data): array
    {
        $constraints = [
            // Name (required string, max 255)
            'name' => [
                new Assert\NotBlank(['message' => 'Назва гуртожитку є обов\'язковою.']),
                new Assert\Type('string'),
                new Assert\Length(['max' => 255]),
            ],

            // Address (required string, max 255)
            'address' => [
                new Assert\NotBlank(['message' => 'Адреса є обов\'язковою.']),
                new Assert\Type('string'),
                new Assert\Length(['max' => 255]),
            ],

            // City (required string, max 100)
            'city' => [
                new Assert\NotBlank(['message' => 'Місто є обов\'язковим.']),
                new Assert\Type('string'),
                new Assert\Length(['max' => 100]),
            ],

            // Phone (required string, regex for standard international format)
            'phone' => [
                new Assert\NotBlank(['message' => 'Номер телефону є обов\'язковим.']),
                new Assert\Type('string'),
                // Регулярний вираз для перевірки: починається з + (опціонально), далі від 7 до 15 цифр
                new Assert\Regex([
                    'pattern' => '/^\+?\d{7,15}$/',
                    'message' => 'Телефон має бути у форматі +1234567890 (від 7 до 15 цифр, опціонально з +).',
                ]),
            ],
        ];

        $this->checker->validateRequestDataByConstraints($data, $constraints);

        return $data;
    }
}