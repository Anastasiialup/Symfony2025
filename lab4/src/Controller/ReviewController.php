<?php

namespace App\Controller;

use App\Service\ReviewService;
use App\Service\ValidatorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use InvalidArgumentException;

#[Route('/api/reviews')]
class ReviewController extends AbstractController
{
    public function __construct(
        private ReviewService $reviewService,
        private ValidatorService $validatorService
    ) {}

    /**
     * Отримання пагінованого та відфільтрованого списку відгуків.
     */
    #[Route('', name: 'review_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        // Отримання параметрів пагінації та фільтрації з URL
        $limit = $request->query->getInt('limit', 10);
        $page = $request->query->getInt('page', 1);

        $filters = [
            'dormitoryId' => $request->query->getInt('dormitoryId'),
            'studentId' => $request->query->getInt('studentId'),
            'rating' => $request->query->getInt('rating'),
        ];

        // Видаляємо пусті (нульові) фільтри, щоб не фільтрувати, якщо вони не задані
        $filters = array_filter($filters);

        try {
            $paginatedData = $this->reviewService->getPaginatedAndFiltered($filters, $limit, $page);

            return $this->json($paginatedData, Response::HTTP_OK, [], ['groups' => 'review:read']);

        } catch (InvalidArgumentException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (NotFoundHttpException $e) {
            // Цей виняток може виникнути, якщо запитувана сторінка не існує або пов'язана сутність не знайдена
            return $this->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        } catch (Throwable $e) {
            error_log("Review index error: " . $e->getMessage());
            return $this->json(['message' => 'Could not retrieve Reviews.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Отримання деталей конкретного відгуку.
     */
    #[Route('/{id}', name: 'review_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $review = $this->reviewService->getById($id);

        if (!$review) {
            return $this->json(['message' => 'Review not found'], Response::HTTP_NOT_FOUND);
        }
        return $this->json($review, Response::HTTP_OK, [], ['groups' => 'review:read']);
    }

    /**
     * Створення нового відгуку.
     */
    #[Route('', name: 'review_new', methods: ['POST'])]
    public function new(Request $request): JsonResponse
    {
        $data = $request->toArray();
        $errors = $this->validatorService->validateReview($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        try {
            $newReview = $this->reviewService->createFromRequestData($data);

            return $this->json($newReview, Response::HTTP_CREATED, [], ['groups' => 'review:read']);
        } catch (InvalidArgumentException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (Throwable $e) {
            error_log("Review creation error: " . $e->getMessage());
            return $this->json(['message' => 'Could not create Review.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Редагування існуючого відгуку.
     */
    #[Route('/{id}', name: 'review_edit', methods: ['PUT'])]
    public function edit(int $id, Request $request): JsonResponse
    {
        $data = $request->toArray();
        // Припускаємо, що validateReview приймає другий аргумент для PATCH/PUT
        $errors = $this->validatorService->validateReview($data, true);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        $review = $this->reviewService->getById($id);
        if (!$review) {
            return $this->json(['message' => 'Review not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            $updatedReview = $this->reviewService->updateFromRequestData($review, $data);

            return $this->json($updatedReview, Response::HTTP_OK, [], ['groups' => 'review:read']);
        } catch (InvalidArgumentException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (Throwable $e) {
            error_log("Review update error: " . $e->getMessage());
            return $this->json(['message' => 'Could not update Review.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Видалення відгуку.
     */
    #[Route('/{id}', name: 'review_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $review = $this->reviewService->getById($id);

        if (!$review) {
            return $this->json(['message' => 'Review not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            $this->reviewService->delete($review);
            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        } catch (Throwable $e) {
            error_log("Review deletion error: " . $e->getMessage());
            return $this->json(['message' => 'Could not delete Review.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}