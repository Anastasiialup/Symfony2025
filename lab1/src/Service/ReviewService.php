<?php

namespace App\Service;

use App\Entity\Review;
use App\Repository\ReviewRepository;
use Doctrine\ORM\EntityManagerInterface;

class ReviewService
{
    private EntityManagerInterface $entityManager;
    private ReviewRepository $repository;

    public function __construct(EntityManagerInterface $entityManager, ReviewRepository $repository)
    {
        $this->entityManager = $entityManager;
        $this->repository = $repository;
    }

    /**
     * Створює та зберігає новий відгук.
     */
    public function create(Review $review): Review
    {
        // Бізнес-логіка: встановлення часу створення
        $review->setCreatedAt(new \DateTimeImmutable());

        $this->entityManager->persist($review);
        $this->entityManager->flush();
        return $review;
    }

    /**
     * Повертає список усіх відгуків.
     */
    public function getAll(): array
    {
        return $this->repository->findAll();
    }

    /**
     * Повертає відгук за ID.
     */
    public function getById(int $id): ?Review
    {
        return $this->repository->find($id);
    }

    /**
     * Оновлює відгук.
     */
    public function update(Review $review): Review
    {
        $this->entityManager->flush();
        return $review;
    }

    /**
     * Видаляє відгук.
     */
    public function delete(Review $review): void
    {
        $this->entityManager->remove($review);
        $this->entityManager->flush();
    }
}