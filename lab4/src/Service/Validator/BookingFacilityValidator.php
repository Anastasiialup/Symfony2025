<?php

namespace App\Service\Validator;

use App\Service\RequestCheckerService;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * BookingFacilityValidator - Валідатор для додаткових послуг, пов'язаних з бронюванням.
 */
class BookingFacilityValidator
{
    private RequestCheckerService $checker;

    public function __construct(RequestCheckerService $checker)
    {
        $this->checker = $checker;
    }

    public function validate(array $data): array
    {
        $constraints = [
            // Booking ID (required int)
            'booking' => [
                new Assert\NotBlank(['message' => 'ID бронювання є обов\'язковим.']),
                new Assert\Type('int'),
                new Assert\Positive(),
            ],

            // Facility ID (required int)
            'facility' => [
                new Assert\NotBlank(['message' => 'ID послуги є обов\'язковим.']),
                new Assert\Type('int'),
                new Assert\Positive(),
            ],

            // Quantity (optional int, must be 1 or more)
            'qty' => new Assert\Optional([
                new Assert\Type('int'),
                new Assert\GreaterThanOrEqual(1, ['message' => 'Кількість має бути не менше 1.']),
            ]),
        ];

        $this->checker->validateRequestDataByConstraints($data, $constraints);

        return $data;
    }
}