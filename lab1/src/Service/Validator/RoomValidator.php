<?php

namespace App\Service\Validator;

use App\Service\RequestValidator;

class RoomValidator
{
    private $validator;

    public function __construct(RequestValidator $validator)
    {
        $this->validator = $validator;
    }

    public function validate(array $data): array
    {
        $rules = [
            'dormitory' => ['required' => true],
            'room_number' => ['required' => true, 'type' => 'string'],
            'type' => ['required' => true, 'type' => 'string'],
            'price' => ['required' => false, 'type' => 'float'],
            'capacity' => ['required' => false, 'type' => 'int'],
        ];

        return $this->validator->validate($data, $rules);
    }
}
