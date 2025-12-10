<?php

namespace App\Service;

use App\Entity\Payment;
use App\Entity\Booking; // Припускаємо, що платіж пов'язаний з бронюванням
use App\Repository\PaymentRepository;
use App\Repository\BookingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use DateTimeImmutable;

class PaymentService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private PaymentRepository $paymentRepository,
        private BookingRepository $bookingRepository // Припускаємо, що потрібен репозиторій бронювання
    ) {}

    /**
     * Створює новий платіж.
     *
     * @param array $data Дані, що містять ID бронювання та суму.
     * @return Payment
     * @throws NotFoundHttpException Якщо бронювання не знайдено.
     */
    public function create(array $data): Payment
    {
        if (!isset($data['booking'])) {
            throw new NotFoundHttpException('Booking ID is required.');
        }

        $booking = $this->bookingRepository->find($data['booking']);

        if (!$booking) {
            throw new NotFoundHttpException('Booking with ID ' . $data['booking'] . ' not found.', null, Response::HTTP_NOT_FOUND);
        }

        $payment = new Payment();
        $payment->setBooking($booking);
        $payment->setAmount($data['amount']);
        $payment->setMethod($data['method'] ?? 'unknown');
        $payment->setStatus($data['status'] ?? 'pending');
        $payment->setPaidAt(new DateTimeImmutable($data['paidAt'] ?? 'now'));

        $this->entityManager->persist($payment);
        $this->entityManager->flush();

        return $payment;
    }

    // Додайте інші методи CRUD (getById, update, delete) за потребою
}