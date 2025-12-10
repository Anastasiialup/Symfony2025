<?php

namespace App\Service\Validator;

use App\Service\RequestCheckerService;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * FacilityValidator - Валідатор для додаткових послуг/зручностей.
 */
class FacilityValidator
{
    private RequestCheckerService $checker;

    public function __construct(RequestCheckerService $checker)
    {
        $this->checker = $checker;
    }

    public function validate(array $data): array
    {
        $constraints = [
            // Name (required string)
            'name' => [
                new Assert\NotBlank(['message' => 'Назва послуги є обов\'язковою.']),
                new Assert\Type('string'),
                new Assert\Length(['max' => 100]),
            ],

            // Price (optional float/numeric, positive or zero)
            'price' => new Assert\Optional([
                new Assert\Type(['type' => ['float', 'numeric']]),
                new Assert\PositiveOrZero(['message' => 'Ціна не може бути від\'ємною.']),
            ]),
        ];

        $this->checker->validateRequestDataByConstraints($data, $constraints);

        return $data;
    }
}