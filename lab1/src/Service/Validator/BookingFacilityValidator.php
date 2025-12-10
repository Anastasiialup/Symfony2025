<?php

namespace App\Service\Validator;

use App\Service\RequestValidator;

class BookingFacilityValidator
{
    private $validator;

    public function __construct(RequestValidator $validator)
    {
        $this->validator = $validator;
    }

    public function validate(array $data): array
    {
        $rules = [
            'booking' => ['required' => true],
            'facility' => ['required' => true],
            'qty' => ['required' => false, 'type' => 'int'],
        ];

        return $this->validator->validate($data, $rules);
    }
}
