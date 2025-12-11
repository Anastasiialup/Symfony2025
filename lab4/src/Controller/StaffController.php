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
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

#[Route('/api/staff')]
class StaffController extends AbstractController
{
    /**
     * Контролер тепер залежить тільки від сервісу та валідатора.
     */
    public function __construct(
        private StaffService $staffService,
        private StaffValidator $staffValidator
    ) {}

    /**
     * Отримати список усіх співробітників з пагінацією та фільтрацією.
     */
    #[Route('', name: 'staff_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        // 1. Отримання параметрів пагінації та фільтрації
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);

        $filters = [
            'dormitoryId' => $request->query->get('dormitoryId'), // Фільтр за гуртожитком
            'role' => $request->query->get('role'),             // Фільтр за роллю
            'lastName' => $request->query->get('lastName'),     // Фільтр за прізвищем
        ];

        try {
            // 2. Виклик нового методу сервісу
            $data = $this->staffService->getPaginatedAndFiltered($filters, $limit, $page);

            // Використовуємо JsonResponse з опцією контексту для серіалізації,
            // припускаючи, що сутність Staff має групи серіалізації, але оскільки вони не вказані,
            // повертаємо дані, підготовлені сервісом.
            return $this->json($data, Response::HTTP_OK);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (NotFoundHttpException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        } catch (\Throwable $e) {
            error_log("Staff index error: " . $e->getMessage());
            return $this->json(['message' => 'An error occurred while fetching staff members.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Отримати співробітника за ID.
     */
    #[Route('/{id}', name: 'staff_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $staff = $this->staffService->getById($id);

        if (!$staff) {
            return new JsonResponse(['message' => 'Staff member not found.'], Response::HTTP_NOT_FOUND);
        }

        // Використовуємо стандартну серіалізацію Symfony
        return $this->json($staff, Response::HTTP_OK, [], ['groups' => 'staff:read']);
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

            // Повертаємо створений об'єкт для кращої API-відповіді
            return $this->json($staff, Response::HTTP_CREATED, [], ['groups' => 'staff:read']);

        } catch (NotFoundHttpException $e) {
            return new JsonResponse([
                'message' => 'Could not create Staff member.',
                'error' => $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            error_log("Staff creation error: " . $e->getMessage());
            return new JsonResponse([
                'message' => 'Could not create Staff member.',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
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
        $isPatch = $request->getMethod() === 'PATCH';

        // 2. Валідація
        $errors = $this->staffValidator->validate($requestData, $isPatch);

        if (!empty($errors)) {
            return new JsonResponse([
                'message' => 'Validation Failed',
                'errors' => $errors
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            // 3. Делегування оновлення сервісу
            $updatedStaff = $this->staffService->update($staff, $requestData);

            // Повертаємо оновлений об'єкт
            return $this->json($updatedStaff, Response::HTTP_OK, [], ['groups' => 'staff:read']);

        } catch (NotFoundHttpException $e) {
            return new JsonResponse([
                'message' => 'Could not update Staff member.',
                'error' => $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            error_log("Staff update error: " . $e->getMessage());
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
            error_log("Staff deletion error: " . $e->getMessage());
            return new JsonResponse([
                'message' => 'Could not delete Staff member.',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}