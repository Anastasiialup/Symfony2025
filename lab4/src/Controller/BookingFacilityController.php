<?php

namespace App\Controller;

use App\Service\BookingFacilityService;
use App\Service\ValidatorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use InvalidArgumentException;

#[Route('/api/booking_facilities')]
class BookingFacilityController extends AbstractController
{
    private const ITEMS_PER_PAGE = 10;

    public function __construct(
        private BookingFacilityService $bookingFacilityService,
        private ValidatorService $validatorService
    ) {}

    #[Route('', name: 'booking_facility_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $requestData = $request->query->all();

        // Пагінація
        $limit = (int)($requestData['itemsPerPage'] ?? self::ITEMS_PER_PAGE);
        $page = (int)($requestData['page'] ?? 1);

        // Фільтри
        $filters = [
            'bookingId' => $requestData['bookingId'] ?? null,
            'facilityId' => $requestData['facilityId'] ?? null,
        ];

        // Видаляємо null значення з фільтрів
        $filters = array_filter($filters, fn($value) => !is_null($value));

        try {
            // Виклик сервісу для отримання пагінованих та відфільтрованих даних
            $itemsData = $this->bookingFacilityService->getPaginatedAndFiltered(
                $filters,
                $limit,
                $page
            );

            $response = [
                'items' => $itemsData['items'],
                'totalPageCount' => $itemsData['totalPageCount'],
                'totalItems' => $itemsData['totalItems']
            ];

            return $this->json($response, Response::HTTP_OK, [], ['groups' => 'booking_facility:read']);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Error retrieving BookingFacility list.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'booking_facility_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $item = $this->bookingFacilityService->getById($id);

        if (!$item) {
            return $this->json(['message' => 'BookingFacility item not found'], Response::HTTP_NOT_FOUND);
        }
        return $this->json($item, Response::HTTP_OK, [], ['groups' => 'booking_facility:read']);
    }

    #[Route('', name: 'booking_facility_new', methods: ['POST'])]
    public function new(Request $request): JsonResponse
    {
        $data = $request->toArray();

        // 1. Валідація даних
        $errors = $this->validatorService->validateBookingFacility($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        try {
            // 2. Вся логіка створення інкапсульована в сервісі
            $newItem = $this->bookingFacilityService->createFromRequestData($data);

            return $this->json($newItem, Response::HTTP_CREATED, [], ['groups' => 'booking_facility:read']);
        } catch (InvalidArgumentException $e) {
            // Обробка помилок бізнес-логіки (наприклад, неіснуючий Booking/Facility ID або відсутня ціна)
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not create BookingFacility item.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'booking_facility_edit', methods: ['PUT'])]
    public function edit(int $id, Request $request): JsonResponse
    {
        $data = $request->toArray();
        // Припускаємо, що validateBookingFacility може обробляти часткові оновлення
        $errors = $this->validatorService->validateBookingFacility($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        $item = $this->bookingFacilityService->getById($id);
        if (!$item) {
            return $this->json(['message' => 'BookingFacility item not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            // 2. Вся логіка оновлення інкапсульована в сервісі
            $updatedItem = $this->bookingFacilityService->updateFromRequestData($item, $data);

            return $this->json($updatedItem, Response::HTTP_OK, [], ['groups' => 'booking_facility:read']);
        } catch (InvalidArgumentException $e) {
            // Обробка помилок бізнес-логіки
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not update BookingFacility item.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'booking_facility_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $item = $this->bookingFacilityService->getById($id);

        if (!$item) {
            return $this->json(['message' => 'BookingFacility item not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            $this->bookingFacilityService->delete($item);
            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not delete BookingFacility item.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}