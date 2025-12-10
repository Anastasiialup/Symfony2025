<?php

namespace App\Controller;

use App\Entity\BookingFacility;
use App\Service\BookingFacilityService;
use App\Service\BookingService;
use App\Service\FacilityService;
use App\Service\ValidatorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

#[Route('/api/booking_facilities')]
class BookingFacilityController extends AbstractController
{
    public function __construct(
        private BookingFacilityService $bookingFacilityService,
        private BookingService $bookingService,
        private FacilityService $facilityService,
        private ValidatorService $validatorService
    ) {}

    #[Route('', name: 'booking_facility_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $items = $this->bookingFacilityService->getAll();
        return $this->json($items, 200, [], ['groups' => 'booking_facility:read']);
    }

    #[Route('/{id}', name: 'booking_facility_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $item = $this->bookingFacilityService->getById($id);

        if (!$item) {
            return $this->json(['message' => 'BookingFacility item not found'], 404);
        }
        return $this->json($item, 200, [], ['groups' => 'booking_facility:read']);
    }

    #[Route('', name: 'booking_facility_new', methods: ['POST'])]
    public function new(Request $request): JsonResponse
    {
        $data = $request->toArray();
        $errors = $this->validatorService->validateBookingFacility($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], 400);
        }

        try {
            $booking = $this->bookingService->getById($data['booking']);
            $facility = $this->facilityService->getById($data['facility']);

            if (!$booking || !$facility) {
                return $this->json(['message' => 'Invalid Booking or Facility ID.'], 400);
            }

            // ПЕРЕВІРКА: Припускаємо, що Facility має метод getPrice()
            $facilityPrice = $facility->getPrice();
            if (empty($facilityPrice)) {
                return $this->json(['message' => 'Facility price is required but missing.'], 400);
            }

            $item = new BookingFacility();
            $item->setBooking($booking);
            $item->setFacility($facility);
            $item->setQuantity((int)($data['qty'] ?? 1));

            // <<< ДОДАНО: Встановлюємо обов'язкове поле priceAtBooking, беручи ціну з Facility
            $item->setPriceAtBooking($facilityPrice);

            $newItem = $this->bookingFacilityService->create($item);

            return $this->json($newItem, 201, [], ['groups' => 'booking_facility:read']);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not create BookingFacility item.', 'error' => $e->getMessage()], 500);
        }
    }

    #[Route('/{id}', name: 'booking_facility_edit', methods: ['PUT'])]
    public function edit(int $id, Request $request): JsonResponse
    {
        $data = $request->toArray();
        $errors = $this->validatorService->validateBookingFacility($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], 400);
        }

        $item = $this->bookingFacilityService->getById($id);
        if (!$item) {
            return $this->json(['message' => 'BookingFacility item not found'], 404);
        }

        try {
            $facility = null;
            if (isset($data['booking'])) {
                $booking = $this->bookingService->getById($data['booking']);
                if (!$booking) return $this->json(['message' => 'Invalid Booking ID.'], 400);
                $item->setBooking($booking);
            }
            if (isset($data['facility'])) {
                $facility = $this->facilityService->getById($data['facility']);
                if (!$facility) return $this->json(['message' => 'Invalid Facility ID.'], 400);
                $item->setFacility($facility);
            }

            $item->setQuantity((int)($data['qty'] ?? $item->getQuantity()));

            // Якщо змінюється Facility, оновлюємо ціну
            if ($facility) {
                // ПЕРЕВІРКА: Припускаємо, що Facility має метод getPrice()
                $facilityPrice = $facility->getPrice();
                if (empty($facilityPrice)) {
                    return $this->json(['message' => 'Facility price is required but missing on update.'], 400);
                }
                $item->setPriceAtBooking($facilityPrice);
            }

            // Якщо ціна була передана явно, оновлюємо її
            if (isset($data['priceAtBooking'])) {
                $item->setPriceAtBooking((string)$data['priceAtBooking']);
            }

            $updatedItem = $this->bookingFacilityService->update($item);

            return $this->json($updatedItem, 200, [], ['groups' => 'booking_facility:read']);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not update BookingFacility item.', 'error' => $e->getMessage()], 500);
        }
    }

    #[Route('/{id}', name: 'booking_facility_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $item = $this->bookingFacilityService->getById($id);

        if (!$item) {
            return $this->json(['message' => 'BookingFacility item not found'], 404);
        }

        try {
            $this->bookingFacilityService->delete($item);
            return new JsonResponse(null, 204);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not delete BookingFacility item.', 'error' => $e->getMessage()], 500);
        }
    }
}