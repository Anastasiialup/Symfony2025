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
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

#[Route('/api/payments')]
class PaymentController extends AbstractController
{
    public function __construct(
        private PaymentService $paymentService,
        private ValidatorService $validatorService
    ) {}

    #[Route('', name: 'payment_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        // Отримання параметрів пагінації та фільтрації з запиту
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);

        $filters = [
            'status' => $request->query->get('status'),
            'bookingId' => $request->query->getInt('bookingId'),
        ];

        try {
            // Використання нового методу сервісу
            $result = $this->paymentService->getPaginatedAndFiltered($filters, $limit, $page);

            return $this->json($result, Response::HTTP_OK, [], [
                'groups' => 'payment:read',
                // Додавання метаінформації до заголовків HTTP
                'headers' => [
                    'X-Total-Count' => $result['totalItems'],
                    'X-Total-Pages' => $result['totalPages'],
                    'X-Current-Page' => $result['currentPage'],
                ]
            ]);

        } catch (InvalidArgumentException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (NotFoundHttpException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        } catch (Throwable $e) {
            return $this->json(['message' => 'An error occurred during payment retrieval.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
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
        // ВАЖЛИВО: Передбачається, що validatePayment валідує всі необхідні поля (bookingId, amount, method тощо)
        $errors = $this->validatorService->validatePayment($data, true);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        try {
            // Змінено назву методу для кращої семантики
            $newPayment = $this->paymentService->createFromRequestData($data);

            return $this->json($newPayment, Response::HTTP_CREATED, ['Location' => '/api/payments/' . $newPayment->getId()], ['groups' => 'payment:read']);
        } catch (InvalidArgumentException | NotFoundHttpException $e) {
            // NotFoundHttpException може бути викликаний, якщо Booking не знайдено
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (Throwable $e) {
            // Для цілей налагодження можна залишити $e->getMessage(), але в продакшені краще приховати
            return $this->json(['message' => 'Could not create Payment.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'payment_edit', methods: ['PUT'])]
    public function edit(int $id, Request $request): JsonResponse
    {
        $data = $request->toArray();
        // Припускаємо, що для PUT запиту ми можемо вимагати всі поля, або лише ті, що змінюються.
        // Залишаємо валідацію, як було.
        $errors = $this->validatorService->validatePayment($data, false); // false = не вимагати всі поля

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        $payment = $this->paymentService->getById($id);
        if (!$payment) {
            return $this->json(['message' => 'Payment not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            // Змінено назву методу для кращої семантики
            $updatedPayment = $this->paymentService->updateFromRequestData($payment, $data);

            return $this->json($updatedPayment, Response::HTTP_OK, [], ['groups' => 'payment:read']);
        } catch (InvalidArgumentException | NotFoundHttpException $e) {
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