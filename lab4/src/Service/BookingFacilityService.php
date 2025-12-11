<?php

namespace App\Service;

use App\Entity\BookingFacility;
use App\Repository\BookingFacilityRepository;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;

class BookingFacilityService
{
    private EntityManagerInterface $entityManager;
    private BookingFacilityRepository $repository;
    private BookingService $bookingService;
    private FacilityService $facilityService;

    public function __construct(
        EntityManagerInterface $entityManager,
        BookingFacilityRepository $repository,
        BookingService $bookingService,
        FacilityService $facilityService
    ) {
        $this->entityManager = $entityManager;
        $this->repository = $repository;
        $this->bookingService = $bookingService;
        $this->facilityService = $facilityService;
    }

    /**
     * Отримує пагінований та відфільтрований список BookingFacility, викликаючи метод репозиторію.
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
        $limit = max(1, min(50, $limit)); // Обмеження ліміту (може бути змінено)

        // Делегування запиту репозиторію
        return $this->repository->findPaginatedAndFiltered($filters, $limit, $page);
    }

    /**
     * Створює об'єкт BookingFacility на основі даних із запиту.
     * @param array<string, mixed> $data
     */
    public function createFromRequestData(array $data): BookingFacility
    {
        // 1. Пошук пов'язаних сутностей
        $booking = $this->bookingService->getById($data['booking']);
        $facility = $this->facilityService->getById($data['facility']);

        if (!$booking) {
            throw new InvalidArgumentException("Invalid Booking ID: {$data['booking']}");
        }
        if (!$facility) {
            throw new InvalidArgumentException("Invalid Facility ID: {$data['facility']}");
        }

        // 2. Перевірка ціни
        $facilityPrice = $facility->getPrice();
        if (empty($facilityPrice)) {
            throw new InvalidArgumentException("Facility price is required but missing for Facility ID: {$facility->getId()}.");
        }

        // 3. Створення та налаштування об'єкта
        $item = new BookingFacility();
        $item->setBooking($booking);
        $item->setFacility($facility);
        $item->setQuantity((int)($data['qty'] ?? 1));

        // Встановлення ціни на момент бронювання (беремо з Facility)
        $item->setPriceAtBooking($facilityPrice);

        // 4. Збереження
        $this->entityManager->persist($item);
        $this->entityManager->flush();

        return $item;
    }

    /**
     * Оновлює існуючий об'єкт BookingFacility.
     * @param array<string, mixed> $data
     */
    public function updateFromRequestData(BookingFacility $item, array $data): BookingFacility
    {
        // Оновлення Booking
        if (isset($data['booking'])) {
            $booking = $this->bookingService->getById($data['booking']);
            if (!$booking) {
                throw new InvalidArgumentException("Invalid Booking ID: {$data['booking']}");
            }
            $item->setBooking($booking);
        }

        // Оновлення Facility
        if (isset($data['facility'])) {
            $facility = $this->facilityService->getById($data['facility']);
            if (!$facility) {
                throw new InvalidArgumentException("Invalid Facility ID: {$data['facility']}");
            }
            $item->setFacility($facility);

            // Якщо Facility змінився, оновлюємо priceAtBooking
            $facilityPrice = $facility->getPrice();
            if (empty($facilityPrice)) {
                throw new InvalidArgumentException("Facility price is required but missing for Facility ID: {$facility->getId()}.");
            }
            $item->setPriceAtBooking($facilityPrice);
        }

        // Оновлення Quantity
        if (isset($data['qty'])) {
            $item->setQuantity((int)$data['qty']);
        }

        // Явне оновлення priceAtBooking (якщо передано)
        if (isset($data['priceAtBooking'])) {
            $item->setPriceAtBooking((string)$data['priceAtBooking']);
        }

        $this->entityManager->flush();
        return $item;
    }

    // --- CRUD операції без бізнес-логіки ---

    public function getById(int $id): ?BookingFacility
    {
        return $this->repository->find($id);
    }

    public function delete(BookingFacility $item): void
    {
        $this->entityManager->remove($item);
        $this->entityManager->flush();
    }
}