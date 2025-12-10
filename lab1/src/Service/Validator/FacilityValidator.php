<?php

namespace App\Service\Validator;

use App\Service\RequestValidator;

class FacilityValidator
{
    private $validator;

    public function __construct(RequestValidator $validator)
    {
        $this->validator = $validator;
    }

    public function validate(array $data): array
    {
        $rules = [
            'name' => ['required' => true, 'type' => 'string'],
            'price' => ['required' => false, 'type' => 'float'],
        ];

        return $this->validator->validate($data, $rules);
    }
}
