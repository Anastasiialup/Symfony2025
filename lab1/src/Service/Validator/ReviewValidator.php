<?php

namespace App\Service\Validator;

use App\Service\RequestValidator;

class ReviewValidator
{
    private $validator;

    public function __construct(RequestValidator $validator)
    {
        $this->validator = $validator;
    }

    public function validate(array $data, bool $isPatch = false): array
    {
        // Встановлюємо правила валідації для створення відгуку
        $rules = [
            // Поле 'booking' повністю виключено з валідації.

            // Student та Dormitory потрібні для зв'язків
            'student' => ['required' => !$isPatch, 'type' => 'int'],
            'dormitory' => ['required' => !$isPatch, 'type' => 'int'],

            // Rating обов'язковий і має бути цілим числом
            'rating' => ['required' => !$isPatch, 'type' => 'int', 'min' => 1, 'max' => 5],

            // Comment не є обов'язковим
            'comment' => ['required' => false, 'type' => 'string'],
        ];

        return $this->validator->validate($data, $rules);
    }
}