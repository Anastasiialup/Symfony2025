<?php

namespace App\Service;

use App\Entity\Staff;
use App\Repository\StaffRepository;
use Doctrine\ORM\EntityManagerInterface;

class StaffService
{
    private EntityManagerInterface $entityManager;
    private StaffRepository $repository;

    public function __construct(EntityManagerInterface $entityManager, StaffRepository $repository)
    {
        $this->entityManager = $entityManager;
        $this->repository = $repository;
    }

    /**
     * Створює та зберігає нового співробітника.
     */
    public function create(Staff $staff): Staff
    {
        $this->entityManager->persist($staff);
        $this->entityManager->flush();
        return $staff;
    }

    /**
     * Повертає список усіх співробітників.
     */
    public function getAll(): array
    {
        return $this->repository->findAll();
    }

    /**
     * Повертає співробітника за ID.
     */
    public function getById(int $id): ?Staff
    {
        return $this->repository->find($id);
    }

    /**
     * Оновлює співробітника.
     */
    public function update(Staff $staff): Staff
    {
        $this->entityManager->flush();
        return $staff;
    }

    /**
     * Видаляє співробітника.
     */
    public function delete(Staff $staff): void
    {
        $this->entityManager->remove($staff);
        $this->entityManager->flush();
    }
}