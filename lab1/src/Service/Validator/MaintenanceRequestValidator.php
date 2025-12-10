<?php

namespace App\Service\Validator;

use App\Service\RequestValidator;

class MaintenanceRequestValidator
{
    private $validator;

    public function __construct(RequestValidator $validator)
    {
        $this->validator = $validator;
    }

    public function validate(array $data): array
    {
        $rules = [
            'room' => ['required' => true, 'type' => 'integer'], // ID кімнати
            'student' => ['required' => false, 'type' => 'integer'], // ID студента
            'staffAssigned' => ['required' => false, 'type' => 'integer'], // ID співробітника
            'description' => ['required' => true, 'type' => 'string'],
            'status' => ['required' => true, 'type' => 'string'],
            'createdAt' => ['required' => true, 'type' => 'datetime'],
            'resolvedAt' => ['required' => false, 'type' => 'datetime'],
        ];

        return $this->validator->validate($data, $rules);
    }
}
