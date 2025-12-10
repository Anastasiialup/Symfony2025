<?php

namespace App\Service;

use App\Entity\BookingFacility;
use App\Repository\BookingFacilityRepository;
use Doctrine\ORM\EntityManagerInterface;

class BookingFacilityService
{
    private EntityManagerInterface $entityManager;
    private BookingFacilityRepository $repository;

    public function __construct(EntityManagerInterface $entityManager, BookingFacilityRepository $repository)
    {
        $this->entityManager = $entityManager;
        $this->repository = $repository;
    }

    /**
     * Створює та зберігає запис про додаткову послугу до бронювання.
     */
    public function create(BookingFacility $bookingFacility): BookingFacility
    {
        // Бізнес-логіка: розрахунок priceAtBooking на момент створення
        // $bookingFacility->setPriceAtBooking($bookingFacility->getFacility()->getPrice());

        $this->entityManager->persist($bookingFacility);
        $this->entityManager->flush();
        return $bookingFacility;
    }

    /**
     * Повертає список усіх додаткових послуг до бронювань.
     */
    public function getAll(): array
    {
        return $this->repository->findAll();
    }

    /**
     * Повертає запис за ID.
     */
    public function getById(int $id): ?BookingFacility
    {
        return $this->repository->find($id);
    }

    /**
     * Оновлює запис.
     */
    public function update(BookingFacility $bookingFacility): BookingFacility
    {
        $this->entityManager->flush();
        return $bookingFacility;
    }

    /**
     * Видаляє запис.
     */
    public function delete(BookingFacility $bookingFacility): void
    {
        $this->entityManager->remove($bookingFacility);
        $this->entityManager->flush();
    }
}