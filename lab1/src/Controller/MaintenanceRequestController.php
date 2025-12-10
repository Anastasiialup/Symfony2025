<?php

namespace App\Controller;

use App\Entity\MaintenanceRequest;
use App\Service\MaintenanceRequestService;
use App\Service\RoomService;
use App\Service\StudentService;
use App\Service\StaffService;
use App\Service\ValidatorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;
use DateTimeImmutable; // Додано для використання в методі edit

#[Route('/api/maintenance_requests')]
class MaintenanceRequestController extends AbstractController
{
    public function __construct(
        private MaintenanceRequestService $requestService,
        private RoomService $roomService,
        private StudentService $studentService,
        private StaffService $staffService,
        private ValidatorService $validatorService
    ) {}

    #[Route('', name: 'maintenance_request_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $requests = $this->requestService->getAll();
        // Виправлено: використання константи GROUP_READ
        return $this->json($requests, 200, [], ['groups' => MaintenanceRequest::GROUP_READ]);
    }

    #[Route('/{id}', name: 'maintenance_request_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $request = $this->requestService->getById($id);

        if (!$request) {
            return $this->json(['message' => 'Maintenance Request not found'], 404);
        }
        // Виправлено: використання константи GROUP_READ
        return $this->json($request, 200, [], ['groups' => MaintenanceRequest::GROUP_READ]);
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
            $room = $this->roomService->getById($data['room']);
            if (!$room) return $this->json(['message' => 'Invalid Room ID.'], 400);

            $maintenanceRequest = new MaintenanceRequest();
            $maintenanceRequest->setRoom($room);
            $maintenanceRequest->setDescription($data['description']);
            $maintenanceRequest->setStatus($data['status']);

            // Необов'язкові поля
            if (isset($data['student']) && $student = $this->studentService->getById($data['student'])) {
                $maintenanceRequest->setStudent($student);
            }
            if (isset($data['staffAssigned']) && $staff = $this->staffService->getById($data['staffAssigned'])) {
                $maintenanceRequest->setStaffAssigned($staff);
            }

            $newRequest = $this->requestService->create($maintenanceRequest);

            // Виправлено: використання константи GROUP_READ
            return $this->json($newRequest, 201, [], ['groups' => MaintenanceRequest::GROUP_READ]);
        } catch (Throwable $e) {
            // Зберігаємо виведення помилки для налагодження
            return $this->json(['message' => 'Could not create Maintenance Request.', 'error' => $e->getMessage()], 500);
        }
    }

    #[Route('/{id}', name: 'maintenance_request_edit', methods: ['PUT'])]
    public function edit(int $id, Request $request): JsonResponse
    {
        $data = $request->toArray();
        $errors = $this->validatorService->validateMaintenanceRequest($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], 400);
        }

        $maintenanceRequest = $this->requestService->getById($id);
        if (!$maintenanceRequest) {
            return $this->json(['message' => 'Maintenance Request not found'], 404);
        }

        try {
            if (isset($data['room'])) {
                $room = $this->roomService->getById($data['room']);
                if (!$room) return $this->json(['message' => 'Invalid Room ID.'], 400);
                $maintenanceRequest->setRoom($room);
            }

            // Оновлення полів
            $maintenanceRequest->setDescription($data['description'] ?? $maintenanceRequest->getDescription());
            $maintenanceRequest->setStatus($data['status'] ?? $maintenanceRequest->getStatus());

            // Оновлення зв'язків
            if (isset($data['student']) && $student = $this->studentService->getById($data['student'])) {
                $maintenanceRequest->setStudent($student);
            }
            if (isset($data['staffAssigned']) && $staff = $this->staffService->getById($data['staffAssigned'])) {
                $maintenanceRequest->setStaffAssigned($staff);
            }

            // Впевнюємося, що використовуємо DateTimeImmutable, як виправлено в сутності
            if (isset($data['resolvedAt'])) {
                // Використовуємо \DateTimeImmutable (або просто DateTimeImmutable, якщо додано use)
                $maintenanceRequest->setResolvedAt(new DateTimeImmutable($data['resolvedAt']));
            }

            $updatedRequest = $this->requestService->update($maintenanceRequest);

            // Виправлено: використання константи GROUP_READ
            return $this->json($updatedRequest, 200, [], ['groups' => MaintenanceRequest::GROUP_READ]);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not update Maintenance Request.', 'error' => $e->getMessage()], 500);
        }
    }

    #[Route('/{id}', name: 'maintenance_request_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $request = $this->requestService->getById($id);

        if (!$request) {
            return $this->json(['message' => 'Maintenance Request not found'], 404);
        }

        try {
            $this->requestService->delete($request);
            return new JsonResponse(null, 204);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not delete Maintenance Request.', 'error' => $e->getMessage()], 500);
        }
    }
}