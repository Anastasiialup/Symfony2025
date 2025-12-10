<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Service\BookingService;
use App\Service\StudentService;
use App\Service\RoomService;
use App\Service\ValidatorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

#[Route('/api/bookings')]
class BookingController extends AbstractController
{
    public function __construct(
        private BookingService $bookingService,
        private StudentService $studentService,
        private RoomService $roomService,
        private ValidatorService $validatorService
    ) {}

    #[Route('', name: 'booking_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $bookings = $this->bookingService->getAll();
        return $this->json($bookings, 200, [], ['groups' => 'booking:read']);
    }

    #[Route('/{id}', name: 'booking_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $booking = $this->bookingService->getById($id);

        if (!$booking) {
            return $this->json(['message' => 'Booking not found'], 404);
        }
        return $this->json($booking, 200, [], ['groups' => 'booking:read']);
    }

    #[Route('', name: 'booking_new', methods: ['POST'])]
    public function new(Request $request): JsonResponse
    {
        $data = $request->toArray();
        $errors = $this->validatorService->validateBooking($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], 400);
        }

        try {
            $student = $this->studentService->getById($data['student']);
            $room = $this->roomService->getById($data['room']);

            if (!$student || !$room) {
                return $this->json(['message' => 'Invalid Student or Room ID.'], 400);
            }

            $booking = new Booking();
            $booking->setStudent($student);
            $booking->setRoom($room);
            $booking->setCheckIn(new \DateTimeImmutable($data['check_in']));
            $booking->setCheckOut(new \DateTimeImmutable($data['check_out']));
            $booking->setStatus($data['status'] ?? 'pending');

            // ВИПРАВЛЕНО: Встановлюємо totalPrice з вхідних даних, якщо воно є,
            // інакше встановлюємо '0.00'. BookingService розрахує його, якщо він '0.00'.
            $initialPrice = isset($data['total_price']) ? (string)$data['total_price'] : '0.00';
            $booking->setTotalPrice($initialPrice);

            $newBooking = $this->bookingService->create($booking);

            return $this->json($newBooking, 201, [], ['groups' => 'booking:read']);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not create Booking.', 'error' => $e->getMessage()], 500);
        }
    }

    #[Route('/{id}', name: 'booking_edit', methods: ['PUT'])]
    public function edit(int $id, Request $request): JsonResponse
    {
        $data = $request->toArray();
        $errors = $this->validatorService->validateBooking($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], 400);
        }

        $booking = $this->bookingService->getById($id);
        if (!$booking) {
            return $this->json(['message' => 'Booking not found'], 404);
        }

        try {
            if (isset($data['student'])) {
                $student = $this->studentService->getById($data['student']);
                if (!$student) return $this->json(['message' => 'Invalid Student ID.'], 400);
                $booking->setStudent($student);
            }
            if (isset($data['room'])) {
                $room = $this->roomService->getById($data['room']);
                if (!$room) return $this->json(['message' => 'Invalid Room ID.'], 400);
                $booking->setRoom($room);
            }

            // ВИПРАВЛЕНО: Використання getCheckIn() замість старого getStartDate()
            $booking->setCheckIn(isset($data['check_in']) ? new \DateTimeImmutable($data['check_in']) : $booking->getCheckIn());
            // ВИПРАВЛЕНО: Використання getCheckOut() замість старого getEndDate()
            $booking->setCheckOut(isset($data['check_out']) ? new \DateTimeImmutable($data['check_out']) : $booking->getCheckOut());

            $booking->setStatus($data['status'] ?? $booking->getStatus());

            if (isset($data['total_price'])) {
                $booking->setTotalPrice($data['total_price']);
            }

            $updatedBooking = $this->bookingService->update($booking);

            return $this->json($updatedBooking, 200, [], ['groups' => 'booking:read']);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not update Booking.', 'error' => $e->getMessage()], 500);
        }
    }

    #[Route('/{id}', name: 'booking_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $booking = $this->bookingService->getById($id);

        if (!$booking) {
            return $this->json(['message' => 'Booking not found'], 404);
        }

        try {
            $this->bookingService->delete($booking);
            return new JsonResponse(null, 204);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not delete Booking.', 'error' => $e->getMessage()], 500);
        }
    }
}