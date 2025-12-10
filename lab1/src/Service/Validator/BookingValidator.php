<?php

namespace App\Service\Validator;

use App\Service\RequestValidator;

class BookingValidator
{
    private $validator;

    public function __construct(RequestValidator $validator)
    {
        $this->validator = $validator;
    }

    public function validate(array $data): array
    {
        $rules = [
            'student' => ['required' => true],
            'room' => ['required' => true],
            'check_in' => ['required' => true],
            'check_out' => ['required' => true],
            'status' => ['required' => false, 'type' => 'string'],
        ];

        return $this->validator->validate($data, $rules);
    }
}
