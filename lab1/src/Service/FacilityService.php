<?php

namespace App\Service;

use App\Entity\Facility;
use App\Repository\FacilityRepository;
use Doctrine\ORM\EntityManagerInterface;

class FacilityService
{
    private EntityManagerInterface $entityManager;
    private FacilityRepository $repository;

    public function __construct(EntityManagerInterface $entityManager, FacilityRepository $repository)
    {
        $this->entityManager = $entityManager;
        $this->repository = $repository;
    }

    /**
     * Створює та зберігає нову зручність/послугу.
     */
    public function create(Facility $facility): Facility
    {
        $this->entityManager->persist($facility);
        $this->entityManager->flush();
        return $facility;
    }

    /**
     * Повертає список усіх зручностей/послуг.
     */
    public function getAll(): array
    {
        return $this->repository->findAll();
    }

    /**
     * Повертає зручність/послугу за ID.
     */
    public function getById(int $id): ?Facility
    {
        return $this->repository->find($id);
    }

    /**
     * Оновлює зручність/послугу.
     */
    public function update(Facility $facility): Facility
    {
        $this->entityManager->flush();
        return $facility;
    }

    /**
     * Видаляє зручність/послугу.
     */
    public function delete(Facility $facility): void
    {
        $this->entityManager->remove($facility);
        $this->entityManager->flush();
    }
}