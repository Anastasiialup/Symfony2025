<?php

namespace App\Controller;

use App\Service\BookingService;
use App\Service\ValidatorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

#[Route('/api/bookings')]
class BookingController extends AbstractController
{
    // Прибираємо залежності від StudentService та RoomService,
    // оскільки їх має використовувати BookingService
    public function __construct(
        private BookingService $bookingService,
        private ValidatorService $validatorService
    ) {}

    // Константа для полів, необхідних для створення, якщо використовуєте RequestCheckerService
    // private const REQUIRED_FIELDS_FOR_CREATE = ['student', 'room', 'check_in', 'check_out'];

    #[Route('', name: 'booking_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        // CRUD: Read All - Залишається без змін
        $bookings = $this->bookingService->getAll();
        return $this->json($bookings, Response::HTTP_OK, [], ['groups' => 'booking:read']);
    }

    #[Route('/{id}', name: 'booking_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        // CRUD: Read One - Залишається без змін
        $booking = $this->bookingService->getById($id);

        if (!$booking) {
            return $this->json(['message' => 'Booking not found'], Response::HTTP_NOT_FOUND);
        }
        return $this->json($booking, Response::HTTP_OK, [], ['groups' => 'booking:read']);
    }

    #[Route('', name: 'booking_new', methods: ['POST'])]
    public function new(Request $request): JsonResponse
    {
        $data = $request->toArray();

        // 1. Валідація даних
        $errors = $this->validatorService->validateBooking($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        try {
            // 2. Вся логіка створення інкапсульована в сервісі
            $newBooking = $this->bookingService->createFromRequestData($data);

            return $this->json($newBooking, Response::HTTP_CREATED, [], ['groups' => 'booking:read']);
        } catch (Throwable $e) {
            // Обробка помилок (наприклад, неіснуючий Student/Room)
            return $this->json(['message' => 'Could not create Booking.', 'error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}', name: 'booking_edit', methods: ['PUT'])]
    public function edit(int $id, Request $request): JsonResponse
    {
        $data = $request->toArray();

        // 1. Валідація даних
        $errors = $this->validatorService->validateBooking($data, true); // true може означати часткову валідацію

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        $booking = $this->bookingService->getById($id);
        if (!$booking) {
            return $this->json(['message' => 'Booking not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            // 2. Вся логіка оновлення інкапсульована в сервісі
            $updatedBooking = $this->bookingService->updateFromRequestData($booking, $data);

            return $this->json($updatedBooking, Response::HTTP_OK, [], ['groups' => 'booking:read']);
        } catch (Throwable $e) {
            // Обробка помилок
            return $this->json(['message' => 'Could not update Booking.', 'error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}', name: 'booking_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        // CRUD: Delete - Залишається без змін
        $booking = $this->bookingService->getById($id);

        if (!$booking) {
            return $this->json(['message' => 'Booking not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            $this->bookingService->delete($booking);
            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not delete Booking.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}