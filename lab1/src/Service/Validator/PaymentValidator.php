<?php

namespace App\Service\Validator;

use App\Service\RequestValidator;

class PaymentValidator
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
            'amount' => ['required' => true, 'type' => 'float'],
            'method' => ['required' => false, 'type' => 'string'],
            'paid_at' => ['required' => false, 'type' => 'string'],
        ];

        return $this->validator->validate($data, $rules);
    }
}
