<?php

namespace App\Controller;

use App\Service\PaymentService;
use App\Service\ValidatorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use InvalidArgumentException;

#[Route('/api/payments')]
class PaymentController extends AbstractController
{
    // BookingService перенесено в PaymentService
    public function __construct(
        private PaymentService $paymentService,
        private ValidatorService $validatorService
    ) {}

    #[Route('', name: 'payment_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $payments = $this->paymentService->getAll();
        return $this->json($payments, Response::HTTP_OK, [], ['groups' => 'payment:read']);
    }

    #[Route('/{id}', name: 'payment_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $payment = $this->paymentService->getById($id);

        if (!$payment) {
            return $this->json(['message' => 'Payment not found'], Response::HTTP_NOT_FOUND);
        }
        return $this->json($payment, Response::HTTP_OK, [], ['groups' => 'payment:read']);
    }

    #[Route('', name: 'payment_new', methods: ['POST'])]
    public function new(Request $request): JsonResponse
    {
        $data = $request->toArray();
        $errors = $this->validatorService->validatePayment($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        try {
            // Вся логіка пошуку Booking та створення Payment перенесена до сервісу
            $newPayment = $this->paymentService->createFromRequestData($data);

            return $this->json($newPayment, Response::HTTP_CREATED, ['Location' => '/api/payments/' . $newPayment->getId()], ['groups' => 'payment:read']);
        } catch (InvalidArgumentException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not create Payment.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'payment_edit', methods: ['PUT'])]
    public function edit(int $id, Request $request): JsonResponse
    {
        $data = $request->toArray();
        $errors = $this->validatorService->validatePayment($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        $payment = $this->paymentService->getById($id);
        if (!$payment) {
            return $this->json(['message' => 'Payment not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            // Вся логіка оновлення перенесена до сервісу
            $updatedPayment = $this->paymentService->updateFromRequestData($payment, $data);

            return $this->json($updatedPayment, Response::HTTP_OK, [], ['groups' => 'payment:read']);
        } catch (InvalidArgumentException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not update Payment.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'payment_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $payment = $this->paymentService->getById($id);

        if (!$payment) {
            return $this->json(['message' => 'Payment not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            $this->paymentService->delete($payment);
            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not delete Payment.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}