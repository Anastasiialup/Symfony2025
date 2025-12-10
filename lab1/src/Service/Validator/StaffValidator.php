<?php

namespace App\Service\Validator;

use App\Service\RequestValidator;

class StaffValidator
{
    private $validator;

    public function __construct(RequestValidator $validator)
    {
        $this->validator = $validator;
    }

    /**
     * Валідує вхідні дані для створення або оновлення співробітника.
     * Тепер вимагає 'firstName' та 'lastName' замість 'name'.
     */
    public function validate(array $data): array
    {
        $rules = [
            'dormitory' => ['required' => true],
            // ОНОВЛЕННЯ: Поля 'name' замінені на 'firstName' та 'lastName'
            'firstName' => ['required' => true, 'type' => 'string', 'min_length' => 2, 'max_length' => 100],
            'lastName' => ['required' => true, 'type' => 'string', 'min_length' => 2, 'max_length' => 100],
            'role' => ['required' => false, 'type' => 'string'],
            'email' => ['required' => false, 'type' => 'email'],
            'phone' => ['required' => false, 'type' => 'string'],
        ];

        return $this->validator->validate($data, $rules);
    }
}