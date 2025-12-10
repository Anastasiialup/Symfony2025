<?php

namespace App\Service;

use App\Entity\Review;
use App\Repository\ReviewRepository;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use DateTimeImmutable;

class ReviewService
{
    private EntityManagerInterface $entityManager;
    private ReviewRepository $repository;
    private StudentService $studentService;
    private DormitoryService $dormitoryService;

    public function __construct(
        EntityManagerInterface $entityManager,
        ReviewRepository $repository,
        StudentService $studentService,
        DormitoryService $dormitoryService
    ) {
        $this->entityManager = $entityManager;
        $this->repository = $repository;
        $this->studentService = $studentService;
        $this->dormitoryService = $dormitoryService;
    }

    /**
     * Створює об'єкт Review на основі даних із запиту.
     * @param array<string, mixed> $data
     */
    public function createFromRequestData(array $data): Review
    {
        // 1. Пошук зв'язків
        $student = $this->studentService->getById($data['student']);
        if (!$student) {
            throw new InvalidArgumentException('Invalid Student ID.');
        }

        $dormitory = $this->dormitoryService->getById($data['dormitory']);
        if (!$dormitory) {
            throw new InvalidArgumentException('Invalid Dormitory ID.');
        }

        // 2. Створення та налаштування
        $review = new Review();
        $review->setStudent($student);
        $review->setDormitory($dormitory);
        $review->setRating((int)$data['rating']);
        $review->setComment($data['comment'] ?? null);
        $review->setCreatedAt(new DateTimeImmutable());

        $this->entityManager->persist($review);
        $this->entityManager->flush();

        return $review;
    }

    /**
     * Оновлює існуючий об'єкт Review.
     * @param array<string, mixed> $data
     */
    public function updateFromRequestData(Review $review, array $data): Review
    {
        // ОНОВЛЕННЯ ЗВ'ЯЗКІВ
        if (isset($data['student'])) {
            $student = $this->studentService->getById($data['student']);
            if (!$student) throw new InvalidArgumentException('Invalid Student ID.');
            $review->setStudent($student);
        }
        if (isset($data['dormitory'])) {
            $dormitory = $this->dormitoryService->getById($data['dormitory']);
            if (!$dormitory) throw new InvalidArgumentException('Invalid Dormitory ID.');
            $review->setDormitory($dormitory);
        }

        // ОНОВЛЕННЯ ПОЛІВ
        if (isset($data['rating'])) {
            $review->setRating((int)$data['rating']);
        }
        if (array_key_exists('comment', $data)) {
            $review->setComment($data['comment']);
        }

        $this->entityManager->flush();
        return $review;
    }

    // ... інші CRUD методи (getAll, getById, delete) ...
    public function getAll(): array
    {
        return $this->repository->findAll();
    }

    public function getById(int $id): ?Review
    {
        return $this->repository->find($id);
    }

    public function delete(Review $review): void
    {
        $this->entityManager->remove($review);
        $this->entityManager->flush();
    }
}