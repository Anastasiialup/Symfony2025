<?php

namespace App\Controller;

use App\Entity\Room;
use App\Service\RoomService;
use App\Service\DormitoryService;
use App\Service\ValidatorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

#[Route('/api/rooms')]
class RoomController extends AbstractController
{
    public function __construct(
        private RoomService $roomService,
        private DormitoryService $dormitoryService, // Для встановлення зв'язку
        private ValidatorService $validatorService
    ) {}

    #[Route('', name: 'room_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $rooms = $this->roomService->getAll();
        return $this->json($rooms, 200, [], ['groups' => 'room:read']);
    }

    #[Route('/{id}', name: 'room_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $room = $this->roomService->getById($id);

        if (!$room) {
            return $this->json(['message' => 'Room not found'], 404);
        }
        return $this->json($room, 200, [], ['groups' => 'room:read']);
    }

    #[Route('', name: 'room_new', methods: ['POST'])]
    public function new(Request $request): JsonResponse
    {
        $data = $request->toArray();
        // Припускаємо, що validateRoom тепер перевіряє room_number, type, price_per_month, capacity.
        $errors = $this->validatorService->validateRoom($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], 400);
        }

        try {
            $dormitory = $this->dormitoryService->getById($data['dormitory']);
            if (!$dormitory) {
                return $this->json(['message' => 'Dormitory not found with provided ID.'], 400);
            }

            $room = new Room();
            $room->setDormitory($dormitory);

            // ВИПРАВЛЕНО: Використовуємо setNumber() замість setRoomNumber()
            $room->setNumber($data['room_number']);

            // ВИПРАВЛЕНО: Використовуємо setStatus() замість setType()
            $room->setStatus($data['type']);

            // ВИПРАВЛЕНО: Використовуємо setPricePerMonth() замість setPrice()
            $room->setPricePerMonth((string)($data['price_per_month'] ?? '0.0'));

            $room->setCapacity($data['capacity'] ?? 1);

            $newRoom = $this->roomService->create($room);

            return $this->json($newRoom, 201, [], ['groups' => 'room:read']);
        } catch (Throwable $e) {
            error_log("Room creation error: " . $e->getMessage());
            return $this->json(['message' => 'Could not create Room.', 'error' => $e->getMessage()], 500);
        }
    }

    #[Route('/{id}', name: 'room_edit', methods: ['PUT'])]
    public function edit(int $id, Request $request): JsonResponse
    {
        $data = $request->toArray();
        // Припускаємо, що validateRoom приймає другий аргумент для PATCH/PUT
        $errors = $this->validatorService->validateRoom($data, true);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], 400);
        }

        $room = $this->roomService->getById($id);
        if (!$room) {
            return $this->json(['message' => 'Room not found'], 404);
        }

        try {
            if (isset($data['dormitory'])) {
                $dormitory = $this->dormitoryService->getById($data['dormitory']);
                if (!$dormitory) {
                    return $this->json(['message' => 'Dormitory not found with provided ID.'], 400);
                }
                $room->setDormitory($dormitory);
            }

            // ВИПРАВЛЕНО
            if (isset($data['room_number'])) {
                $room->setNumber($data['room_number']);
            }
            // ВИПРАВЛЕНО
            if (isset($data['type'])) {
                $room->setStatus($data['type']);
            }
            // ВИПРАВЛЕНО
            if (isset($data['price_per_month'])) {
                $room->setPricePerMonth((string)$data['price_per_month']);
            }
            if (isset($data['capacity'])) {
                $room->setCapacity($data['capacity']);
            }

            $updatedRoom = $this->roomService->update($room);

            return $this->json($updatedRoom, 200, [], ['groups' => 'room:read']);
        } catch (Throwable $e) {
            error_log("Room update error: " . $e->getMessage());
            return $this->json(['message' => 'Could not update Room.', 'error' => $e->getMessage()], 500);
        }
    }

    #[Route('/{id}', name: 'room_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $room = $this->roomService->getById($id);

        if (!$room) {
            return $this->json(['message' => 'Room not found'], 404);
        }

        try {
            $this->roomService->delete($room);
            return new JsonResponse(null, 204);
        } catch (Throwable $e) {
            error_log("Room deletion error: " . $e->getMessage());
            return $this->json(['message' => 'Could not delete Room.', 'error' => $e->getMessage()], 500);
        }
    }
}