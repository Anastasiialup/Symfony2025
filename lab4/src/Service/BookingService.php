<?php

namespace App\Service;

use App\Entity\Booking;
use App\Repository\BookingRepository;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Throwable;

class BookingService
{
    private EntityManagerInterface $entityManager;
    private BookingRepository $repository;
    private StudentService $studentService;
    private RoomService $roomService;

    public function __construct(
        EntityManagerInterface $entityManager,
        BookingRepository $repository,
        StudentService $studentService,
        RoomService $roomService
    ) {
        $this->entityManager = $entityManager;
        $this->repository = $repository;
        $this->studentService = $studentService;
        $this->roomService = $roomService;
    }

    /**
     * Отримує пагінований та відфільтрований список бронювань, викликаючи метод репозиторію.
     *
     * @param array<string, mixed> $filters Параметри фільтрації.
     * @param int $limit Максимальна кількість елементів на сторінці.
     * @param int $page Номер сторінки.
     * @return array<string, mixed> Масив, що містить 'items', 'totalPageCount', 'totalItems'.
     */
    public function getPaginatedAndFiltered(array $filters, int $limit, int $page): array
    {
        // Базова валідація параметрів пагінації
        $page = max(1, $page);
        $limit = max(1, min(50, $limit)); // Обмеження ліміту до 50

        // Делегування запиту репозиторію
        return $this->repository->findPaginatedAndFiltered($filters, $limit, $page);
    }

    /**
     * Створює об'єкт Booking на основі даних із запиту і зберігає його.
     * @param array<string, mixed> $data
     */
    public function createFromRequestData(array $data): Booking
    {
        // 1. Пошук пов'язаних сутностей
        $student = $this->studentService->getById($data['student']);
        $room = $this->roomService->getById($data['room']);

        if (!$student) {
            throw new InvalidArgumentException("Invalid Student ID: {$data['student']}");
        }
        if (!$room) {
            throw new InvalidArgumentException("Invalid Room ID: {$data['room']}");
        }

        // 2. Створення та налаштування об'єкта
        $booking = new Booking();
        $booking->setStudent($student);
        $booking->setRoom($room);
        $booking->setCheckIn(new \DateTimeImmutable($data['check_in']));
        $booking->setCheckOut(new \DateTimeImmutable($data['check_out']));
        $booking->setStatus($data['status'] ?? 'pending');

        // Встановлення початкової ціни
        $initialPrice = isset($data['total_price']) ? (string)$data['total_price'] : '0.00';
        $booking->setTotalPrice($initialPrice);

        // 3. Збереження
        $this->entityManager->persist($booking);
        $this->entityManager->flush();

        return $booking;
    }

    /**
     * Оновлює існуючий об'єкт Booking на основі даних із запиту.
     * @param array<string, mixed> $data
     */
    public function updateFromRequestData(Booking $booking, array $data): Booking
    {
        if (isset($data['student'])) {
            $student = $this->studentService->getById($data['student']);
            if (!$student) {
                throw new InvalidArgumentException("Invalid Student ID: {$data['student']}");
            }
            $booking->setStudent($student);
        }

        if (isset($data['room'])) {
            $room = $this->roomService->getById($data['room']);
            if (!$room) {
                throw new InvalidArgumentException("Invalid Room ID: {$data['room']}");
            }
            $booking->setRoom($room);
        }

        if (isset($data['check_in'])) {
            $booking->setCheckIn(new \DateTimeImmutable($data['check_in']));
        }

        if (isset($data['check_out'])) {
            $booking->setCheckOut(new \DateTimeImmutable($data['check_out']));
        }

        if (isset($data['status'])) {
            $booking->setStatus($data['status']);
        }

        if (isset($data['total_price'])) {
            $booking->setTotalPrice((string)$data['total_price']);
        }

        $this->entityManager->flush();
        return $booking;
    }

    // --- CRUD операції без бізнес-логіки (без пагінації) ---

    /**
     * Повертає запис за ID.
     */
    public function getById(int $id): ?Booking
    {
        return $this->repository->find($id);
    }

    /**
     * Видаляє запис.
     */
    public function delete(Booking $booking): void
    {
        $this->entityManager->remove($booking);
        $this->entityManager->flush();
    }
}