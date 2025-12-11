<?php

namespace App\Controller;

use App\Service\DormitoryService;
use App\Service\ValidatorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use InvalidArgumentException;

// Встановлюємо базовий маршрут для гуртожитків
#[Route('/api/dormitories')]
class DormitoryController extends AbstractController
{
    // Інжект залежностей через конструктор
    public function __construct(
        private DormitoryService $dormitoryService,
        private ValidatorService $validatorService
    ) {}

    /**
     * Отримання списку всіх гуртожитків (не пагіновано, залишаємо для зворотньої сумісності).
     * GET /api/dormitories
     */
    #[Route('', name: 'dormitory_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $dormitories = $this->dormitoryService->getAll();
        return $this->json($dormitories, Response::HTTP_OK, [], ['groups' => 'dormitory:read']);
    }

    /**
     * Отримання пагінованого та відфільтрованого списку гуртожитків.
     * GET /api/dormitories/filtered?page=1&limit=10&city=Kyiv&name=Main
     */
    #[Route('/filtered', name: 'dormitory_filtered_index', methods: ['GET'])]
    public function filteredIndex(Request $request): JsonResponse
    {
        // Отримання параметрів запиту
        $filters = $request->query->all();
        $page = (int) ($filters['page'] ?? 1);
        $limit = (int) ($filters['limit'] ?? 10);

        // Валідація основних параметрів пагінації
        if ($page < 1 || $limit < 1) {
            return $this->json(['message' => 'Page and limit must be positive integers.'], Response::HTTP_BAD_REQUEST);
        }

        try {
            // Викликаємо сервіс для отримання пагінованих даних
            $result = $this->dormitoryService->getPaginatedAndFiltered($filters, $limit, $page);

            // Формуємо відповідь, включаючи мета-дані пагінації
            return $this->json(
                $result,
                Response::HTTP_OK,
                [],
                ['groups' => 'dormitory:read']
            );
        } catch (Throwable $e) {
            error_log("Dormitory filtered index error: " . $e->getMessage());
            return $this->json(['message' => 'Error fetching filtered list.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Створення нового гуртожитку.
     * POST /api/dormitories
     */
    #[Route('', name: 'dormitory_new', methods: ['POST'])]
    public function new(Request $request): JsonResponse
    {
        $data = $request->toArray(); // Використовуємо $request->toArray() для прямого отримання декодованого JSON

        // 1. Валідація даних
        $errors = $this->validatorService->validateDormitory($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        try {
            // 2. Вся логіка створення інкапсульована в сервісі
            $newDormitory = $this->dormitoryService->createFromRequestData($data);

            // Повертаємо 201 Created
            return $this->json($newDormitory, Response::HTTP_CREATED, [], ['groups' => 'dormitory:read']);
        } catch (InvalidArgumentException $e) {
            // Обробка помилок бізнес-логіки
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (Throwable $e) {
            error_log("Dormitory creation error: " . $e->getMessage());
            return $this->json(['message' => 'Could not create Dormitory.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Отримання деталей конкретного гуртожитку.
     * GET /api/dormitories/{id}
     */
    #[Route('/{id}', name: 'dormitory_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $dormitory = $this->dormitoryService->getById($id);

        if (!$dormitory) {
            return $this->json(['message' => 'Dormitory not found.'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($dormitory, Response::HTTP_OK, [], ['groups' => 'dormitory:read']);
    }

    /**
     * Редагування існуючого гуртожитку.
     * PUT /api/dormitories/{id}
     */
    #[Route('/{id}', name: 'dormitory_edit', methods: ['PUT'])]
    public function edit(int $id, Request $request): JsonResponse
    {
        $dormitory = $this->dormitoryService->getById($id);
        if (!$dormitory) {
            return $this->json(['message' => 'Dormitory not found.'], Response::HTTP_NOT_FOUND);
        }

        $data = $request->toArray();

        // Валідація оновлених даних (необхідна для PUT/PATCH)
        $errors = $this->validatorService->validateDormitory($data); // Припускаємо, що валідатор може обробляти часткові дані

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        try {
            // 2. Вся логіка оновлення інкапсульована в сервісі
            $updatedDormitory = $this->dormitoryService->updateFromRequestData($dormitory, $data);

            return $this->json($updatedDormitory, Response::HTTP_OK, [], ['groups' => 'dormitory:read']);
        } catch (InvalidArgumentException $e) {
            // Обробка помилок бізнес-логіки
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not update Dormitory.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Видалення гуртожитку.
     * DELETE /api/dormitories/{id}
     */
    #[Route('/{id}', name: 'dormitory_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $dormitory = $this->dormitoryService->getById($id);

        if (!$dormitory) {
            return $this->json(['message' => 'Dormitory not found.'], Response::HTTP_NOT_FOUND);
        }

        try {
            $this->dormitoryService->delete($dormitory);
            return $this->json(null, Response::HTTP_NO_CONTENT); // 204 No Content
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not delete Dormitory.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}