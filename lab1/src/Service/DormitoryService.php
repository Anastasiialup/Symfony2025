<?php

namespace App\Service;

use App\Entity\Dormitory;
use App\Repository\DormitoryRepository;
use Doctrine\ORM\EntityManagerInterface;

class DormitoryService
{
    private EntityManagerInterface $entityManager;
    private DormitoryRepository $repository;

    public function __construct(EntityManagerInterface $entityManager, DormitoryRepository $repository)
    {
        $this->entityManager = $entityManager;
        $this->repository = $repository;
    }

    /**
     * Створює та зберігає новий гуртожиток.
     */
    public function create(Dormitory $dormitory): Dormitory
    {
        $this->entityManager->persist($dormitory);
        $this->entityManager->flush();
        return $dormitory;
    }

    /**
     * Повертає список усіх гуртожитків.
     */
    public function getAll(): array
    {
        return $this->repository->findAll();
    }

    /**
     * Повертає гуртожиток за ID.
     */
    public function getById(int $id): ?Dormitory
    {
        return $this->repository->find($id);
    }

    /**
     * Оновлює гуртожиток.
     */
    public function update(Dormitory $dormitory): Dormitory
    {
        // У цьому методі зазвичай достатньо лише flush, оскільки об'єкт уже відстежується Doctrine.
        $this->entityManager->flush();
        return $dormitory;
    }

    /**
     * Видаляє гуртожиток.
     */
    public function delete(Dormitory $dormitory): void
    {
        $this->entityManager->remove($dormitory);
        $this->entityManager->flush();
    }
}