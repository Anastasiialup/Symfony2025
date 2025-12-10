<?php

namespace App\Service\Validator;

use App\Service\RequestValidator;

class DormitoryValidator
{
    private $validator;

    public function __construct(RequestValidator $validator)
    {
        $this->validator = $validator;
    }

    public function validate(array $data): array
    {
        // Встановлюємо всі ключові поля як обов'язкові для створення гуртожитку.
        // Я додав додаткові правила, як-от 'max_length' та 'regex' для телефону.
        $rules = [
            'name' => ['required' => true, 'type' => 'string', 'max_length' => 255],
            'address' => ['required' => true, 'type' => 'string', 'max_length' => 255],
            'city' => ['required' => true, 'type' => 'string', 'max_length' => 100],
            // !!! ВАЖЛИВО: Додано обов'язкове поле 'phone' з перевіркою формату
            'phone' => ['required' => true, 'type' => 'string', 'regex' => '/^\+?\d{7,15}$/'],
        ];

        return $this->validator->validate($data, $rules);
    }
}