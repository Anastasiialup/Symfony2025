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
    // Константа для кількості елементів за замовчуванням
    private const ITEMS_PER_PAGE = 10;

    public function __construct(
        private BookingService $bookingService,
        private ValidatorService $validatorService
    ) {}

    #[Route('', name: 'booking_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        // 1. Збір параметрів з URL-запиту
        $requestData = $request->query->all();

        // Пагінація
        $limit = (int)($requestData['itemsPerPage'] ?? self::ITEMS_PER_PAGE);
        $page = (int)($requestData['page'] ?? 1);

        // Фільтри (за ID студента, ID кімнати, та статусом)
        $filters = [
            'studentId' => $requestData['studentId'] ?? null,
            'roomId' => $requestData['roomId'] ?? null,
            'status' => $requestData['status'] ?? null,
        ];

        // Видаляємо null-значення з фільтрів, щоб не передавати їх у репозиторій
        $filters = array_filter($filters, fn($value) => !is_null($value));

        try {
            // 2. Виклик сервісу для отримання пагінованих та відфільтрованих даних
            $bookingsData = $this->bookingService->getPaginatedAndFiltered(
                $filters,
                $limit,
                $page
            );

            // 3. Формування відповіді: bookings, totalPageCount, totalItems
            $response = [
                'bookings' => $bookingsData['items'],
                'totalPageCount' => $bookingsData['totalPageCount'],
                'totalItems' => $bookingsData['totalItems']
            ];

            // Використовуємо групу серіалізації 'booking:read'
            return $this->json($response, Response::HTTP_OK, [], ['groups' => 'booking:read']);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Error retrieving Booking list.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'booking_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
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
            $newBooking = $this->bookingService->createFromRequestData($data);

            return $this->json($newBooking, Response::HTTP_CREATED, [], ['groups' => 'booking:read']);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['message' => 'Could not create Booking.', 'error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not create Booking.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'booking_edit', methods: ['PUT'])]
    public function edit(int $id, Request $request): JsonResponse
    {
        $data = $request->toArray();

        // 1. Валідація даних
        $errors = $this->validatorService->validateBooking($data, true);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        $booking = $this->bookingService->getById($id);
        if (!$booking) {
            return $this->json(['message' => 'Booking not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            $updatedBooking = $this->bookingService->updateFromRequestData($booking, $data);

            return $this->json($updatedBooking, Response::HTTP_OK, [], ['groups' => 'booking:read']);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['message' => 'Could not update Booking.', 'error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not update Booking.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'booking_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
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