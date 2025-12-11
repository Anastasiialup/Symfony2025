<?php

namespace App\Controller;

use App\Service\RoomService;
use App\Service\ValidatorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use InvalidArgumentException;

#[Route('/api/rooms')]
class RoomController extends AbstractController
{
    public function __construct(
        private RoomService $roomService,
        private ValidatorService $validatorService
    ) {}

    #[Route('', name: 'room_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        // 1. Отримання параметрів пагінації та фільтрації
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);

        $filters = [
            'dormitoryId' => $request->query->get('dormitoryId'), // Фільтр за гуртожитком
            'capacity' => $request->query->get('capacity'),     // Фільтр за місткістю
            'status' => $request->query->get('status'),         // Фільтр за статусом (type)
        ];

        try {
            // 2. Виклик нового методу сервісу
            $data = $this->roomService->getPaginatedAndFiltered($filters, $limit, $page);

            return $this->json($data, Response::HTTP_OK, [], ['groups' => 'room:read']);
        } catch (InvalidArgumentException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (NotFoundHttpException $e) {
            // Обробка, якщо не знайдено пов'язаний ID або запитувана сторінка
            return $this->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        } catch (Throwable $e) {
            error_log("Room index error: " . $e->getMessage());
            return $this->json(['message' => 'An error occurred while fetching rooms.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'room_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $room = $this->roomService->getById($id);

        if (!$room) {
            return $this->json(['message' => 'Room not found'], Response::HTTP_NOT_FOUND);
        }
        return $this->json($room, Response::HTTP_OK, [], ['groups' => 'room:read']);
    }

    #[Route('', name: 'room_new', methods: ['POST'])]
    public function new(Request $request): JsonResponse
    {
        $data = $request->toArray();
        // ВАЖЛИВО: Валідатор повинен перевіряти 'dormitoryId', а не 'dormitory'
        $errors = $this->validatorService->validateRoom($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        try {
            $newRoom = $this->roomService->createFromRequestData($data);

            return $this->json($newRoom, Response::HTTP_CREATED, [], ['groups' => 'room:read']);
        } catch (InvalidArgumentException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (NotFoundHttpException $e) {
            // Обробка, якщо не знайдено пов'язаний Dormitory
            return $this->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        } catch (Throwable $e) {
            error_log("Room creation error: " . $e->getMessage());
            return $this->json(['message' => 'Could not create Room.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'room_edit', methods: ['PUT', 'PATCH'])]
    public function edit(int $id, Request $request): JsonResponse
    {
        $data = $request->toArray();
        $isPatch = $request->getMethod() === 'PATCH';
        $errors = $this->validatorService->validateRoom($data, $isPatch);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        $room = $this->roomService->getById($id);
        if (!$room) {
            return $this->json(['message' => 'Room not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            $updatedRoom = $this->roomService->updateFromRequestData($room, $data);

            return $this->json($updatedRoom, Response::HTTP_OK, [], ['groups' => 'room:read']);
        } catch (InvalidArgumentException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (NotFoundHttpException $e) {
            // Обробка, якщо не знайдено пов'язаний Dormitory
            return $this->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        } catch (Throwable $e) {
            error_log("Room update error: " . $e->getMessage());
            return $this->json(['message' => 'Could not update Room.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'room_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $room = $this->roomService->getById($id);

        if (!$room) {
            return $this->json(['message' => 'Room not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            $this->roomService->delete($room);
            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        } catch (Throwable $e) {
            error_log("Room deletion error: " . $e->getMessage());
            return $this->json(['message' => 'Could not delete Room.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}