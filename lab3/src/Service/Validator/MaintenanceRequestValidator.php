<?php

namespace App\Service\Validator;

use App\Service\RequestCheckerService;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * MaintenanceRequestValidator - Валідатор для запитів на обслуговування/ремонт.
 */
class MaintenanceRequestValidator
{
    private RequestCheckerService $checker;

    public function __construct(RequestCheckerService $checker)
    {
        $this->checker = $checker;
    }

    public function validate(array $data): array
    {
        $constraints = [
            // Room ID (required int)
            'room' => [
                new Assert\NotBlank(['message' => 'ID кімнати є обов\'язковим.']),
                new Assert\Type('int'),
                new Assert\Positive(),
            ],

            // Student ID (optional int)
            'student' => new Assert\Optional([
                new Assert\Type('int'),
                new Assert\Positive(),
            ]),

            // Staff Assigned ID (optional int)
            'staffAssigned' => new Assert\Optional([
                new Assert\Type('int'),
                new Assert\Positive(),
            ]),

            // Description (required string)
            'description' => [
                new Assert\NotBlank(['message' => 'Опис проблеми є обов\'язковим.']),
                new Assert\Type('string'),
                new Assert\Length(['min' => 10, 'max' => 1000]),
            ],

            // Status (required string, restrict to known statuses)
            'status' => [
                new Assert\NotBlank(['message' => 'Статус запиту є обов\'язковим.']),
                new Assert\Type('string'),
                new Assert\Choice([
                    'choices' => ['pending', 'in_progress', 'resolved', 'closed'],
                    'message' => 'Недійсне значення статусу. Дозволено: pending, in_progress, resolved, closed.',
                ]),
            ],

            // Created At (required datetime string)
            'createdAt' => [
                new Assert\NotBlank(['message' => 'Час створення є обов\'язковим.']),
                new Assert\DateTime(['message' => 'createdAt має бути дійсною датою/часом.']),
            ],

            // Resolved At (optional datetime string)
            'resolvedAt' => new Assert\Optional([
                new Assert\DateTime(['message' => 'resolvedAt має бути дійсною датою/часом.']),
            ]),
        ];

        $this->checker->validateRequestDataByConstraints($data, $constraints);

        return $data;
    }
}