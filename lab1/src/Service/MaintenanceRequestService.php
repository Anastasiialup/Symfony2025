<?php

namespace App\Service;

use App\Entity\MaintenanceRequest;
use App\Repository\MaintenanceRequestRepository;
use Doctrine\ORM\EntityManagerInterface;

class MaintenanceRequestService
{
    private EntityManagerInterface $entityManager;
    private MaintenanceRequestRepository $repository;

    public function __construct(EntityManagerInterface $entityManager, MaintenanceRequestRepository $repository)
    {
        $this->entityManager = $entityManager;
        $this->repository = $repository;
    }

    /**
     * Створює та зберігає новий запит на обслуговування.
     */
    public function create(MaintenanceRequest $request): MaintenanceRequest
    {
        // Бізнес-логіка: встановлення часу створення
        $request->setCreatedAt(new \DateTimeImmutable());

        $this->entityManager->persist($request);
        $this->entityManager->flush();
        return $request;
    }

    /**
     * Повертає список усіх запитів.
     */
    public function getAll(): array
    {
        return $this->repository->findAll();
    }

    /**
     * Повертає запит за ID.
     */
    public function getById(int $id): ?MaintenanceRequest
    {
        return $this->repository->find($id);
    }

    /**
     * Оновлює запит (наприклад, зміна статусу або призначення співробітника).
     */
    public function update(MaintenanceRequest $request): MaintenanceRequest
    {
        $this->entityManager->flush();
        return $request;
    }

    /**
     * Видаляє запит.
     */
    public function delete(MaintenanceRequest $request): void
    {
        $this->entityManager->remove($request);
        $this->entityManager->flush();
    }
}