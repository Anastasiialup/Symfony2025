<?php

namespace App\Controller;

use App\Entity\MaintenanceRequest;
use App\Service\MaintenanceRequestService;
use App\Service\ValidatorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpFoundation\Response;
use InvalidArgumentException;
use Throwable;

#[Route('/api/maintenance_requests')]
class MaintenanceRequestController extends AbstractController
{
    // Група серіалізації для запитів на обслуговування
    private const GROUP_READ = 'maintenance_request:read';

    public function __construct(
        private MaintenanceRequestService $requestService,
        private ValidatorService $validatorService
    ) {}

    /**
     * Отримує пагінований та відфільтрований список запитів на обслуговування.
     * Параметри: page (int), limit (int), status (string), room (int).
     */
    #[Route('', name: 'maintenance_request_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        // Отримання параметрів пагінації з Query String. Дефолти: page=1, limit=10.
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);

        // Фільтрація: статус та ID кімнати
        $filters = [
            'status' => $request->query->get('status'),
            'room_id' => $request->query->getInt('room', null), // Фільтрація за ID кімнати
        ];

        try {
            // Виклик сервісу для отримання пагінованих та відфільтрованих даних
            $result = $this->requestService->getPaginatedAndFiltered($filters, $limit, $page);

            // Повернення результату (елементи + метаінформація про пагінацію)
            return $this->json($result, Response::HTTP_OK, [], ['groups' => self::GROUP_READ]);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Не вдалося отримати запити на обслуговування.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Повертає один запит на обслуговування за ID.
     * Використовує ParamConverter для автоматичного завантаження.
     */
    #[Route('/{id}', name: 'maintenance_request_show', methods: ['GET'])]
    public function show(MaintenanceRequest $maintenanceRequest): JsonResponse
    {
        return $this->json($maintenanceRequest, Response::HTTP_OK, [], ['groups' => self::GROUP_READ]);
    }

    /**
     * Створює новий запит на обслуговування.
     */
    #[Route('', name: 'maintenance_request_new', methods: ['POST'])]
    public function new(Request $request): JsonResponse
    {
        $data = $request->toArray();
        // Валідація вхідних даних
        $errors = $this->validatorService->validateMaintenanceRequest($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        try {
            // Вся логіка пошуку сутностей та створення тепер у сервісі
            $newRequest = $this->requestService->create($data);

            return $this->json($newRequest, Response::HTTP_CREATED, [], ['groups' => self::GROUP_READ]);
        } catch (NotFoundHttpException $e) {
            // Перехоплюємо помилки Not Found для пов'язаних сутностей (Room, Student, Staff)
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Не вдалося створити запит на обслуговування.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Оновлює існуючий запит на обслуговування.
     * Використовує ParamConverter для автоматичного завантаження.
     */
    #[Route('/{id}', name: 'maintenance_request_edit', methods: ['PUT'])]
    public function edit(MaintenanceRequest $maintenanceRequest, Request $request): JsonResponse
    {
        $data = $request->toArray();
        // Валідація (має бути адаптована для PUT, коли не всі поля обов'язкові)
        $errors = $this->validatorService->validateMaintenanceRequest($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        try {
            // Передаємо сутність та дані для оновлення сервісу
            $updatedRequest = $this->requestService->update($maintenanceRequest, $data);

            return $this->json($updatedRequest, Response::HTTP_OK, [], ['groups' => self::GROUP_READ]);
        } catch (NotFoundHttpException $e) {
            // Пов'язана сутність не знайдена
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (InvalidArgumentException $e) {
            // Наприклад, неправильний формат дати
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Не вдалося оновити запит на обслуговування.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Видаляє запит на обслуговування за ID.
     * Використовує ParamConverter для автоматичного завантаження.
     */
    #[Route('/{id}', name: 'maintenance_request_delete', methods: ['DELETE'])]
    public function delete(MaintenanceRequest $maintenanceRequest): JsonResponse
    {
        try {
            $this->requestService->delete($maintenanceRequest);
            // Успішне видалення повертає 204 No Content
            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Не вдалося видалити запит на обслуговування.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}