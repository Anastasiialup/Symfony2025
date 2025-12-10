<?php

namespace App\Controller;

use App\Entity\Payment;
use App\Service\PaymentService;
use App\Service\BookingService;
use App\Service\ValidatorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

#[Route('/api/payments')]
class PaymentController extends AbstractController
{
    public function __construct(
        private PaymentService $paymentService,
        private BookingService $bookingService,
        private ValidatorService $validatorService
    ) {}

    /**
     * Отримати список усіх платежів.
     * Serialization: Використовує вбудований серіалізатор з групою 'payment:read'.
     */
    #[Route('', name: 'payment_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        // Цей метод коректний. Якщо масив порожній, перевірте, чи є дані у базі.
        // Якщо дані є, але масив порожній, ПЕРЕВІРТЕ АНОТАЦІЇ #[Groups] В ENTITY.
        $payments = $this->paymentService->getAll();
        return $this->json($payments, 200, [], ['groups' => 'payment:read']);
    }

    #[Route('/{id}', name: 'payment_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $payment = $this->paymentService->getById($id);

        if (!$payment) {
            return $this->json(['message' => 'Payment not found'], 404);
        }
        return $this->json($payment, 200, [], ['groups' => 'payment:read']);
    }

    #[Route('', name: 'payment_new', methods: ['POST'])]
    public function new(Request $request): JsonResponse
    {
        $data = $request->toArray();
        $errors = $this->validatorService->validatePayment($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], 400);
        }

        try {
            // 1. Перевірка Booking
            $booking = $this->bookingService->getById($data['booking'] ?? null);

            if (!$booking) {
                return $this->json(['message' => 'Invalid or missing Booking ID.'], 400);
            }

            // 2. Створення сутності
            $payment = new Payment();
            $payment->setBooking($booking);

            // DECIMAL: Приведення до рядка, оскільки Amount у БД (DECIMAL) має бути точним.
            $payment->setAmount((string)$data['amount']);

            $payment->setMethod($data['method'] ?? 'cash');

            // Дата: використання DateTimeImmutable
            $paidAt = isset($data['paid_at'])
                ? new \DateTimeImmutable($data['paid_at'])
                : new \DateTimeImmutable();

            $payment->setPaidAt($paidAt);

            // Встановлення статусу за замовчуванням при створенні
            $payment->setStatus($data['status'] ?? 'pending');

            $newPayment = $this->paymentService->create($payment);

            return $this->json($newPayment, 201, ['Location' => '/api/payments/' . $newPayment->getId()], ['groups' => 'payment:read']);
        } catch (Throwable $e) {
            // Уникайте виведення $e->getMessage() на продакшені, але корисно для дебагу
            return $this->json(['message' => 'Could not create Payment.', 'error' => $e->getMessage()], 500);
        }
    }

    #[Route('/{id}', name: 'payment_edit', methods: ['PUT'])]
    public function edit(int $id, Request $request): JsonResponse
    {
        $data = $request->toArray();
        $errors = $this->validatorService->validatePayment($data);

        // При PUT ми дозволяємо часткове оновлення, тому перевірка валідатора може бути м'якшою,
        // але тут вона залишається, як у вашому оригіналі.
        if (!empty($errors) && array_key_exists('amount', $data)) {
            return $this->json(['errors' => $errors], 400);
        }

        $payment = $this->paymentService->getById($id);
        if (!$payment) {
            return $this->json(['message' => 'Payment not found'], 404);
        }

        try {
            // Оновлення Booking (якщо передано)
            if (isset($data['booking'])) {
                $booking = $this->bookingService->getById($data['booking']);
                if (!$booking) return $this->json(['message' => 'Invalid Booking ID.'], 400);
                $payment->setBooking($booking);
            }

            // Amount: Приведення до рядка для точності (Types::DECIMAL)
            if (isset($data['amount'])) {
                $payment->setAmount((string)$data['amount']);
            }

            // Method
            if (isset($data['method'])) {
                $payment->setMethod($data['method']);
            }

            // Status
            if (isset($data['status'])) {
                $payment->setStatus($data['status']);
            }

            // PaidAt
            if (isset($data['paid_at'])) {
                $payment->setPaidAt(new \DateTimeImmutable($data['paid_at']));
            }

            $updatedPayment = $this->paymentService->update($payment);

            return $this->json($updatedPayment, 200, [], ['groups' => 'payment:read']);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not update Payment.', 'error' => $e->getMessage()], 500);
        }
    }

    #[Route('/{id}', name: 'payment_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $payment = $this->paymentService->getById($id);

        if (!$payment) {
            return $this->json(['message' => 'Payment not found'], 404);
        }

        try {
            $this->paymentService->delete($payment);
            return new JsonResponse(null, 204);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not delete Payment.', 'error' => $e->getMessage()], 500);
        }
    }
}