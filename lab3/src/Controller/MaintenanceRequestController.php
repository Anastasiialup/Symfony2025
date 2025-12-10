<?php

namespace App\Controller;

use App\Entity\MaintenanceRequest;
use App\Service\MaintenanceRequestService;
use App\Service\ValidatorService; // Припускаємо, що цей сервіс залишається для валідації вхідних даних
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use InvalidArgumentException;
use Throwable;

#[Route('/api/maintenance_requests')]
class MaintenanceRequestController extends AbstractController
{
    private const GROUP_READ = 'maintenance_request:read'; // Для зручності, хоча краще використовувати константу з сутності

    public function __construct(
        private MaintenanceRequestService $requestService,
        private ValidatorService $validatorService
        // Інші сервіси (RoomService, StudentService, StaffService) тепер інжектуються та використовуються всередині MaintenanceRequestService.
    ) {}

    #[Route('', name: 'maintenance_request_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $requests = $this->requestService->getAll();
        // Використання константи для груп серіалізації
        return $this->json($requests, 200, [], ['groups' => self::GROUP_READ]);
    }

    #[Route('/{id}', name: 'maintenance_request_show', methods: ['GET'])]
    // Використовуємо ParamConverter: Symfony автоматично знайде запит за {id} або кине NotFoundHttpException.
    public function show(MaintenanceRequest $maintenanceRequest): JsonResponse
    {
        return $this->json($maintenanceRequest, 200, [], ['groups' => self::GROUP_READ]);
    }

    #[Route('', name: 'maintenance_request_new', methods: ['POST'])]
    public function new(Request $request): JsonResponse
    {
        $data = $request->toArray();
        $errors = $this->validatorService->validateMaintenanceRequest($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], 400);
        }

        try {
            // Вся логіка пошуку сутностей тепер у сервісі
            $newRequest = $this->requestService->create($data);

            return $this->json($newRequest, 201, [], ['groups' => self::GROUP_READ]);
        } catch (NotFoundHttpException $e) {
            // Перехоплюємо помилки Not Found (наприклад, якщо не знайдено Room/Student/Staff) як 400 Bad Request
            return $this->json(['message' => $e->getMessage()], 400);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not create Maintenance Request.', 'error' => $e->getMessage()], 500);
        }
    }

    #[Route('/{id}', name: 'maintenance_request_edit', methods: ['PUT'])]
    // ParamConverter автоматично завантажує сутність
    public function edit(MaintenanceRequest $maintenanceRequest, Request $request): JsonResponse
    {
        $data = $request->toArray();
        $errors = $this->validatorService->validateMaintenanceRequest($data);
        // Примітка: Валідатор має бути адаптований для PUT (коли не всі поля обов'язкові)

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], 400);
        }

        try {
            // Передаємо сутність та дані для оновлення сервісу
            $updatedRequest = $this->requestService->update($maintenanceRequest, $data);

            return $this->json($updatedRequest, 200, [], ['groups' => self::GROUP_READ]);
        } catch (NotFoundHttpException $e) {
            // Перехоплюємо помилки Not Found для пов'язаних сутностей
            return $this->json(['message' => $e->getMessage()], 400);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not update Maintenance Request.', 'error' => $e->getMessage()], 500);
        }
    }

    #[Route('/{id}', name: 'maintenance_request_delete', methods: ['DELETE'])]
    // ParamConverter знову використовується для автоматичного завантаження
    public function delete(MaintenanceRequest $maintenanceRequest): JsonResponse
    {
        try {
            $this->requestService->delete($maintenanceRequest);
            return new JsonResponse(null, 204);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not delete Maintenance Request.', 'error' => $e->getMessage()], 500);
        }
    }
}