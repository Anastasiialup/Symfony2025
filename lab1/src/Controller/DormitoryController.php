<?php

namespace App\Controller;

use App\Entity\Dormitory;
use App\Service\DormitoryService;
use App\Service\ValidatorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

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
     * Отримання списку всіх гуртожитків.
     * GET /api/dormitories
     */
    #[Route('', name: 'dormitory_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        // Використовуємо сервіс для отримання всіх записів
        $dormitories = $this->dormitoryService->getAll();
        // Серіалізація з групою 'dormitory:read' для уникнення циклічних посилань
        return $this->json($dormitories, 200, [], ['groups' => 'dormitory:read']);
    }

    /**
     * Створення нового гуртожитку.
     * POST /api/dormitories
     */
    #[Route('', name: 'dormitory_new', methods: ['POST'])]
    public function new(Request $request): JsonResponse
    {
        // 1. Отримуємо вміст запиту (сирий JSON)
        $content = $request->getContent();
        // 2. Декодуємо JSON у PHP-масив
        $data = json_decode($content, true);

        // 3. ПЕРЕВІРКА КОРЕКТНОСТІ JSON
        if (json_last_error() !== JSON_ERROR_NONE) {
            // Помилка декодування JSON (наприклад, синтаксична помилка)
            return $this->json([
                'error' => 'Invalid JSON payload. Check syntax.',
                'details' => json_last_error_msg(),
                'raw_content' => $content,
            ], 400);
        }

        if (!is_array($data) || empty($data)) {
            // ПОМИЛКА: ЗАПИТ ПУСТИЙ. Повертаємо те, що ми отримали.
            return $this->json([
                'error' => 'Request data is empty. Ensure you are sending RAW JSON.',
                'raw_content_received' => $content, // <--- КРИТИЧНА ІНФОРМАЦІЯ: ЩО САМЕ ПРИЙШЛО
                'decoded_data_result' => $data      // <--- КРИТИЧНА ІНФОРМАЦІЯ: РЕЗУЛЬТАТ ДЕКОДУВАННЯ
            ], 400);
        }

        // Якщо все добре, продовжуємо валідацію та обробку
        $errors = $this->validatorService->validateDormitory($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], 400);
        }

        try {
            $dormitory = new Dormitory();

            // Встановлення властивостей
            $dormitory->setName($data['name']);
            $dormitory->setAddress($data['address']);
            $dormitory->setCity($data['city']);
            $dormitory->setPhone($data['phone']);

            // Створення сутності через сервіс
            $newDormitory = $this->dormitoryService->create($dormitory);

            // Повертаємо 201 Created
            return $this->json($newDormitory, 201, [], ['groups' => 'dormitory:read']);
        } catch (Throwable $e) {
            error_log("Dormitory creation error: " . $e->getMessage());
            return $this->json(['message' => 'Could not create Dormitory.', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Отримання деталей конкретного гуртожитку.
     * GET /api/dormitories/{id}
     */
    #[Route('/{id}', name: 'dormitory_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        // Використовуємо сервіс для пошуку за ID
        $dormitory = $this->dormitoryService->getById($id);

        if (!$dormitory) {
            return $this->json(['message' => 'Dormitory not found.'], 404);
        }

        return $this->json($dormitory, 200, [], ['groups' => 'dormitory:read']);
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
            return $this->json(['message' => 'Dormitory not found.'], 404);
        }

        // Отримуємо сирий вміст
        $content = $request->getContent();
        $data = json_decode($content, true);

        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
            return $this->json(['error' => 'Invalid JSON body.'], 400);
        }

        // Валідація оновлених даних
        $errors = $this->validatorService->validateDormitory($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], 400);
        }

        try {
            // Оновлення полів, якщо вони присутні в запиті
            if (array_key_exists('name', $data)) {
                $dormitory->setName($data['name']);
            }
            if (array_key_exists('address', $data)) {
                $dormitory->setAddress($data['address']);
            }
            if (array_key_exists('city', $data)) {
                $dormitory->setCity($data['city']);
            }
            if (array_key_exists('phone', $data)) {
                $dormitory->setPhone($data['phone']);
            }

            // Оновлення сутності через сервіс
            $updatedDormitory = $this->dormitoryService->update($dormitory);

            return $this->json($updatedDormitory, 200, [], ['groups' => 'dormitory:read']);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not update Dormitory.', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Видалення гуртожитку.
     * DELETE /api/dormitories/{id}
     */
    #[Route('/{id}', name: 'dormitory_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        // Знаходимо сутність, яку потрібно видалити
        $dormitory = $this->dormitoryService->getById($id);

        if (!$dormitory) {
            return $this->json(['message' => 'Dormitory not found.'], 404);
        }

        try {
            // Видалення сутності через сервіс
            $this->dormitoryService->delete($dormitory);
            return $this->json(null, 204); // 204 No Content після успішного видалення
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not delete Dormitory.', 'error' => $e->getMessage()], 500);
        }
    }
}