<?php

namespace App\Service\Validator;

use App\Service\RequestValidator;

class StudentValidator
{
    private $validator;

    public function __construct(RequestValidator $validator)
    {
        $this->validator = $validator;
    }

    public function validate(array $data): array
    {
        $rules = [
            'first_name' => ['required' => true, 'type' => 'string'],
            'last_name' => ['required' => true, 'type' => 'string'],
            'email' => ['required' => true, 'type' => 'string'],
            'phone' => ['required' => false, 'type' => 'string'],
        ];

        return $this->validator->validate($data, $rules);
    }
}
