<?php

namespace App\Service;

use App\Entity\Payment;
use App\Repository\PaymentRepository;
use Doctrine\ORM\EntityManagerInterface;

class PaymentService
{
    private EntityManagerInterface $entityManager;
    private PaymentRepository $repository;

    public function __construct(EntityManagerInterface $entityManager, PaymentRepository $repository)
    {
        $this->entityManager = $entityManager;
        $this->repository = $repository;
    }

    /**
     * Створює та зберігає новий платіж.
     */
    public function create(Payment $payment): Payment
    {
        // Бізнес-логіка: оновлення статусу відповідного бронювання (Booking)
        // $payment->getBooking()->setStatus('paid');

        $this->entityManager->persist($payment);
        $this->entityManager->flush();
        return $payment;
    }

    /**
     * Повертає список усіх платежів.
     */
    public function getAll(): array
    {
        return $this->repository->findAll();
    }

    /**
     * Повертає платіж за ID.
     */
    public function getById(int $id): ?Payment
    {
        return $this->repository->find($id);
    }

    /**
     * Оновлює платіж (наприклад, зміна статусу на 'confirmed').
     */
    public function update(Payment $payment): Payment
    {
        $this->entityManager->flush();
        return $payment;
    }

    /**
     * Видаляє платіж.
     */
    public function delete(Payment $payment): void
    {
        $this->entityManager->remove($payment);
        $this->entityManager->flush();
    }
}