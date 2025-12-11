<?php

namespace App\Service;

use App\Entity\Facility;
use App\Repository\FacilityRepository;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;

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
     * Створює об'єкт Facility на основі даних із запиту і зберігає його.
     * @param array<string, mixed> $data
     */
    public function createFromRequestData(array $data): Facility
    {
        $facility = new Facility();
        // Припускаємо, що Facility має поле 'name'
        $facility->setName($data['name']);

        $this->entityManager->persist($facility);
        $this->entityManager->flush();

        return $facility;
    }

    /**
     * Оновлює існуючий об'єкт Facility на основі даних із запиту.
     * @param array<string, mixed> $data
     */
    public function updateFromRequestData(Facility $facility, array $data): Facility
    {
        // Оновлення поля 'name', якщо воно присутнє в запиті
        if (array_key_exists('name', $data)) {
            $facility->setName($data['name']);
        }

        $this->entityManager->flush();
        return $facility;
    }

    /**
     * Отримує пагінований та відфільтрований список зручностей.
     * @param array<string, mixed> $filters Параметри фільтрації (наприклад, 'name').
     * @param int $limit Максимальна кількість елементів.
     * @param int $page Номер сторінки.
     * @return array<string, mixed> Результат з елементами та мета-даними пагінації.
     */
    public function getPaginatedAndFiltered(array $filters, int $limit, int $page): array
    {
        // Делегування логіки репозиторію
        return $this->repository->findPaginatedAndFiltered($filters, $limit, $page);
    }

    // --- CRUD операції без бізнес-логіки ---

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
     * Видаляє зручність/послугу.
     */
    public function delete(Facility $facility): void
    {
        $this->entityManager->remove($facility);
        $this->entityManager->flush();
    }
}