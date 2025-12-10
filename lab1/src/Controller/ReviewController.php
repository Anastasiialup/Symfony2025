<?php

namespace App\Controller;

use App\Entity\Review;
use App\Service\ReviewService;
use App\Service\StudentService; // Потрібен для зв'язку зі студентом
use App\Service\DormitoryService; // Потрібен для зв'язку з гуртожитком
use App\Service\ValidatorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;
use DateTimeImmutable; // Використовуємо DateTimeImmutable для createdAt

#[Route('/api/reviews')]
class ReviewController extends AbstractController
{
    // Інжекція необхідних сервісів
    public function __construct(
        private ReviewService $reviewService,
        private StudentService $studentService,
        private DormitoryService $dormitoryService,
        private ValidatorService $validatorService
    ) {}

    /**
     * Отримання списку всіх відгуків.
     */
    #[Route('', name: 'review_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $reviews = $this->reviewService->getAll();
        // Припускаємо, що група серіалізації 'review:read' налаштована в Review.php
        return $this->json($reviews, 200, [], ['groups' => 'review:read']);
    }

    /**
     * Отримання деталей конкретного відгуку.
     */
    #[Route('/{id}', name: 'review_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $review = $this->reviewService->getById($id);

        if (!$review) {
            return $this->json(['message' => 'Review not found'], 404);
        }
        return $this->json($review, 200, [], ['groups' => 'review:read']);
    }

    /**
     * Створення нового відгуку.
     * Необхідні поля в запиті: student (ID), dormitory (ID), rating, comment.
     */
    #[Route('', name: 'review_new', methods: ['POST'])]
    public function new(Request $request): JsonResponse
    {
        $data = $request->toArray();
        // Валідація вхідних даних
        $errors = $this->validatorService->validateReview($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], 400);
        }

        try {
            // 1. ПОШУК ІСНУЮЧИХ СУТНОСТЕЙ (ЗВ'ЯЗКИ)

            // Зв'язок Student
            $student = $this->studentService->getById($data['student']);
            if (!$student) {
                return $this->json(['message' => 'Invalid Student ID.'], 400);
            }

            // Зв'язок Dormitory
            $dormitory = $this->dormitoryService->getById($data['dormitory']);
            if (!$dormitory) {
                return $this->json(['message' => 'Invalid Dormitory ID.'], 400);
            }

            // 2. СТВОРЕННЯ ТА ЗАПОВНЕННЯ ОБ'ЄКТА
            $review = new Review();

            // Встановлення обов'язкових зв'язків
            $review->setStudent($student);
            $review->setDormitory($dormitory);

            // Встановлення полів
            $review->setRating((int)$data['rating']);
            $review->setComment($data['comment'] ?? null);
            $review->setCreatedAt(new DateTimeImmutable());

            $newReview = $this->reviewService->create($review);

            return $this->json($newReview, 201, [], ['groups' => 'review:read']);
        } catch (Throwable $e) {
            error_log("Review creation error: " . $e->getMessage());
            return $this->json(['message' => 'Could not create Review.', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Редагування існуючого відгуку.
     */
    #[Route('/{id}', name: 'review_edit', methods: ['PUT'])]
    public function edit(int $id, Request $request): JsonResponse
    {
        $data = $request->toArray();
        // Використовуємо isPatch=true у валідаторі для дозволу часткового оновлення
        $errors = $this->validatorService->validateReview($data, true);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], 400);
        }

        $review = $this->reviewService->getById($id);
        if (!$review) {
            return $this->json(['message' => 'Review not found'], 404);
        }

        try {
            // ОНОВЛЕННЯ ЗВ'ЯЗКІВ (якщо вони були передані)
            if (isset($data['student'])) {
                $student = $this->studentService->getById($data['student']);
                if (!$student) return $this->json(['message' => 'Invalid Student ID.'], 400);
                $review->setStudent($student);
            }
            if (isset($data['dormitory'])) {
                $dormitory = $this->dormitoryService->getById($data['dormitory']);
                if (!$dormitory) return $this->json(['message' => 'Invalid Dormitory ID.'], 400);
                $review->setDormitory($dormitory);
            }

            // ОНОВЛЕННЯ ПОЛІВ
            if (isset($data['rating'])) {
                $review->setRating((int)$data['rating']);
            }
            // Оновлюємо коментар, якщо він присутній, інакше залишаємо старий
            $review->setComment($data['comment'] ?? $review->getComment());

            $updatedReview = $this->reviewService->update($review);

            return $this->json($updatedReview, 200, [], ['groups' => 'review:read']);
        } catch (Throwable $e) {
            error_log("Review update error: " . $e->getMessage());
            return $this->json(['message' => 'Could not update Review.', 'error' => $e->getMessage()], 500);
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
            return $this->json(['message' => 'Review not found'], 404);
        }

        try {
            $this->reviewService->delete($review);
            return new JsonResponse(null, 204);
        } catch (Throwable $e) {
            error_log("Review deletion error: " . $e->getMessage());
            return $this->json(['message' => 'Could not delete Review.', 'error' => $e->getMessage()], 500);
        }
    }
}