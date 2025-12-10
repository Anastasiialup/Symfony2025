<?php

namespace App\Service;

use App\Entity\Booking;
use App\Repository\BookingRepository;
use Doctrine\ORM\EntityManagerInterface;

class BookingService
{
    private EntityManagerInterface $entityManager;
    private BookingRepository $repository;

    public function __construct(EntityManagerInterface $entityManager, BookingRepository $repository)
    {
        $this->entityManager = $entityManager;
        $this->repository = $repository;
    }

    /**
     * Створює та зберігає нове бронювання.
     */
    public function create(Booking $booking): Booking
    {
        // Бізнес-логіка: розрахунок загальної вартості (totalPrice) на основі дат та ціни кімнати
        // $booking->setTotalPrice($this->calculatePrice($booking));

        $this->entityManager->persist($booking);
        $this->entityManager->flush();
        return $booking;
    }

    /**
     * Повертає список усіх бронювань.
     */
    public function getAll(): array
    {
        return $this->repository->findAll();
    }

    /**
     * Повертає бронювання за ID.
     */
    public function getById(int $id): ?Booking
    {
        return $this->repository->find($id);
    }

    /**
     * Оновлює бронювання.
     */
    public function update(Booking $booking): Booking
    {
        // Бізнес-логіка: оновлення статусу або перерахунок ціни
        $this->entityManager->flush();
        return $booking;
    }

    /**
     * Видаляє бронювання.
     */
    public function delete(Booking $booking): void
    {
        $this->entityManager->remove($booking);
        $this->entityManager->flush();
    }
}