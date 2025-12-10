<?php

namespace App\Controller;

use App\Entity\Staff;
use App\Service\StaffService;
use App\Service\Validator\StaffValidator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/staff')]
class StaffController extends AbstractController
{
    /**
     * Контролер тепер залежить тільки від сервісу та валідатора.
     * @param StaffService $staffService
     * @param StaffValidator $staffValidator
     */
    public function __construct(
        private StaffService $staffService,
        private StaffValidator $staffValidator
    ) {}

    /**
     * Отримати список усіх співробітників.
     */
    #[Route('', name: 'staff_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $staffMembers = $this->staffService->getAll();

        // Серіалізація даних у JSON-формат
        $data = array_map(function (Staff $staff) {
            return [
                'id' => $staff->getId(),
                // Отримання ID гуртожитку відбувається тут, якщо сервіс повертає об'єкти Staff
                'dormitoryId' => $staff->getDormitory() ? $staff->getDormitory()->getId() : null,
                'firstName' => $staff->getFirstName(),
                'lastName' => $staff->getLastName(),
                'role' => $staff->getRole(),
                'email' => $staff->getEmail(),
                'phone' => $staff->getPhone(),
            ];
        }, $staffMembers);

        return new JsonResponse($data);
    }

    /**
     * Створити нового співробітника.
     */
    #[Route('', name: 'staff_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $requestData = json_decode($request->getContent(), true);

        // 1. Валідація
        $errors = $this->staffValidator->validate($requestData);

        if (!empty($errors)) {
            return new JsonResponse([
                'message' => 'Validation Failed',
                'errors' => $errors
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            // 2. Делегування створення сервісу (сервіс обробляє пошук Dormitory)
            $staff = $this->staffService->create($requestData);

            return new JsonResponse([
                'message' => 'Staff member created successfully.',
                'id' => $staff->getId()
            ], Response::HTTP_CREATED);

        } catch (\Exception $e) {
            // Обробка помилок (включаючи NotFoundHttpException з сервісу)
            $statusCode = $e->getCode() === Response::HTTP_NOT_FOUND ? Response::HTTP_NOT_FOUND : Response::HTTP_INTERNAL_SERVER_ERROR;

            return new JsonResponse([
                'message' => 'Could not create Staff member.',
                'error' => $e->getMessage()
            ], $statusCode);
        }
    }

    /**
     * Оновити існуючого співробітника.
     */
    #[Route('/{id}', name: 'staff_update', methods: ['PUT', 'PATCH'])]
    public function update(Request $request, int $id): JsonResponse
    {
        // 1. Пошук співробітника (або кидання 404)
        $staff = $this->staffService->getById($id);

        if (!$staff) {
            return new JsonResponse(['message' => 'Staff member not found.'], Response::HTTP_NOT_FOUND);
        }

        $requestData = json_decode($request->getContent(), true);

        // 2. Валідація
        $errors = $this->staffValidator->validate($requestData, true);

        if (!empty($errors)) {
            return new JsonResponse([
                'message' => 'Validation Failed',
                'errors' => $errors
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            // 3. Делегування оновлення сервісу
            $this->staffService->update($staff, $requestData);

            return new JsonResponse(['message' => 'Staff member updated successfully.'], Response::HTTP_OK);

        } catch (\Exception $e) {
            $statusCode = $e->getCode() === Response::HTTP_NOT_FOUND ? Response::HTTP_NOT_FOUND : Response::HTTP_INTERNAL_SERVER_ERROR;
            return new JsonResponse([
                'message' => 'Could not update Staff member.',
                'error' => $e->getMessage()
            ], $statusCode);
        }
    }

    /**
     * Видалити співробітника.
     */
    #[Route('/{id}', name: 'staff_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $staff = $this->staffService->getById($id);

        if (!$staff) {
            return new JsonResponse(['message' => 'Staff member not found.'], Response::HTTP_NOT_FOUND);
        }

        try {
            $this->staffService->delete($staff);

            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => 'Could not delete Staff member.',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}