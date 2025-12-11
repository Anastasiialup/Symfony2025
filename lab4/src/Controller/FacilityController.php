<?php

namespace App\Controller;

use App\Service\FacilityService;
use App\Service\ValidatorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use InvalidArgumentException;

#[Route('/api/facilities')]
class FacilityController extends AbstractController
{
    public function __construct(
        private FacilityService $facilityService,
        private ValidatorService $validatorService
    ) {}

    /**
     * Отримує пагінований та відфільтрований список зручностей.
     * Параметри: page (int), limit (int), name (string, для фільтрації).
     */
    #[Route('', name: 'facility_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        // Отримання параметрів пагінації з Query String. Дефолти: page=1, limit=10.
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);

        // Отримання параметрів фільтрації (за назвою)
        $filters = [
            'name' => $request->query->get('name'),
        ];

        try {
            // Виклик сервісу для отримання пагінованих та відфільтрованих даних
            $result = $this->facilityService->getPaginatedAndFiltered($filters, $limit, $page);

            // Повернення даних (список зручностей + метаінформація про пагінацію)
            // Використовуємо групу 'facility:read' для серіалізації
            return $this->json($result, Response::HTTP_OK, [], ['groups' => 'facility:read']);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not retrieve Facilities.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Повертає одну зручність за ID.
     */
    #[Route('/{id}', name: 'facility_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $facility = $this->facilityService->getById($id);

        if (!$facility) {
            return $this->json(['message' => 'Facility not found'], Response::HTTP_NOT_FOUND);
        }
        return $this->json($facility, Response::HTTP_OK, [], ['groups' => 'facility:read']);
    }

    /**
     * Створює нову зручність.
     */
    #[Route('', name: 'facility_new', methods: ['POST'])]
    public function new(Request $request): JsonResponse
    {
        $data = $request->toArray();
        // Припускаємо, що валідатор перевіряє необхідні поля (наприклад, 'name')
        $errors = $this->validatorService->validateFacility($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        try {
            // Створення об'єкта та його збереження через сервіс
            $newFacility = $this->facilityService->createFromRequestData($data);

            return $this->json($newFacility, Response::HTTP_CREATED, [], ['groups' => 'facility:read']);
        } catch (InvalidArgumentException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not create Facility.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Оновлює існуючу зручність.
     */
    #[Route('/{id}', name: 'facility_edit', methods: ['PUT'])]
    public function edit(int $id, Request $request): JsonResponse
    {
        $data = $request->toArray();
        // Тут може бути м'яка валідація, але для прикладу використовуємо повну
        $errors = $this->validatorService->validateFacility($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        $facility = $this->facilityService->getById($id);
        if (!$facility) {
            return $this->json(['message' => 'Facility not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            // Оновлення об'єкта через сервіс
            $updatedFacility = $this->facilityService->updateFromRequestData($facility, $data);

            return $this->json($updatedFacility, Response::HTTP_OK, [], ['groups' => 'facility:read']);
        } catch (InvalidArgumentException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not update Facility.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Видаляє зручність за ID.
     */
    #[Route('/{id}', name: 'facility_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $facility = $this->facilityService->getById($id);

        if (!$facility) {
            return $this->json(['message' => 'Facility not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            $this->facilityService->delete($facility);
            // Успішне видалення повертає 204 No Content
            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not delete Facility.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}