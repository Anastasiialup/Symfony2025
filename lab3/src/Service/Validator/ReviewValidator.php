<?php

namespace App\Service\Validator;

use App\Service\RequestCheckerService;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * ReviewValidator - Валідатор для відгуків.
 */
class ReviewValidator
{
    private RequestCheckerService $checker;

    public function __construct(RequestCheckerService $checker)
    {
        $this->checker = $checker;
    }

    /**
     * @param array $data Дані запиту
     * @param bool $isPatch Чи є це часткове оновлення (PATCH)
     * @return array Повертає перевірені дані
     */
    public function validate(array $data, bool $isPatch = false): array
    {
        // Визначаємо, які поля є обов'язковими для POST (не-PATCH)
        $requiredConstraint = $isPatch ? new Assert\Optional([]) : new Assert\NotBlank();

        $constraints = [
            // Student ID (int, required for POST)
            'student' => [
                $requiredConstraint,
                new Assert\Type('int'),
                new Assert\Positive(),
            ],

            // Dormitory ID (int, required for POST)
            'dormitory' => [
                $requiredConstraint,
                new Assert\Type('int'),
                new Assert\Positive(),
            ],

            // Rating (int, required for POST, between 1 and 5)
            'rating' => [
                $requiredConstraint,
                new Assert\Type('int'),
                new Assert\Range(['min' => 1, 'max' => 5, 'notInRangeMessage' => 'Рейтинг має бути від {{ min }} до {{ max }}.']),
            ],

            // Comment (optional string)
            'comment' => new Assert\Optional([
                new Assert\Type('string'),
                new Assert\Length(['max' => 500]),
            ]),

            // Booking ID (Якщо воно передається, воно має бути цілим числом, але його наявність не обов'язкова)
            'booking' => new Assert\Optional([
                new Assert\Type('int'),
                new Assert\Positive(),
            ]),
        ];

        $this->checker->validateRequestDataByConstraints($data, $constraints);

        return $data;
    }
}