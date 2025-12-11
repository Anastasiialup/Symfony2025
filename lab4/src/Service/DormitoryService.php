<?php

namespace App\Service;

use App\Entity\Dormitory;
use App\Repository\DormitoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;

class DormitoryService
{
    private EntityManagerInterface $entityManager;
    private DormitoryRepository $repository;

    public function __construct(
        EntityManagerInterface $entityManager,
        DormitoryRepository $repository
    ) {
        $this->entityManager = $entityManager;
        $this->repository = $repository;
    }

    /**
     * Створює об'єкт Dormitory на основі даних із запиту і зберігає його.
     * @param array<string, mixed> $data
     */
    public function createFromRequestData(array $data): Dormitory
    {
        // 1. Створення об'єкта
        $dormitory = new Dormitory();

        // 2. Встановлення властивостей (вся логіка тут)
        $dormitory->setName($data['name']);
        $dormitory->setAddress($data['address']);
        $dormitory->setCity($data['city']);
        $dormitory->setPhone($data['phone']);

        // 3. Збереження
        $this->entityManager->persist($dormitory);
        $this->entityManager->flush();

        return $dormitory;
    }

    /**
     * Оновлює існуючий об'єкт Dormitory на основі даних із запиту.
     * @param array<string, mixed> $data
     */
    public function updateFromRequestData(Dormitory $dormitory, array $data): Dormitory
    {
        // Оновлення полів, якщо вони присутні в запиті
        if (array_key_exists('name', $data)) {
            $dormitory->setName($data['name']);
        }
        if (array_key_exists('address', $data)) {
            $dormitory->setAddress($data['address']);
        }
        if (array_key_exists('city', $data)) {
            $dormitory->setCity($data['city']);
        }
        if (array_key_exists('phone', $data)) {
            $dormitory->setPhone($data['phone']);
        }

        // Збереження змін
        $this->entityManager->flush();
        return $dormitory;
    }

    /**
     * Отримує пагінований та відфільтрований список гуртожитків.
     * @param array<string, mixed> $filters Параметри фільтрації (наприклад, 'city', 'name').
     * @param int $limit Максимальна кількість елементів.
     * @param int $page Номер сторінки.
     * @return array<string, mixed> Результат з елементами та мета-даними пагінації.
     */
    public function getPaginatedAndFiltered(array $filters, int $limit, int $page): array
    {
        // Вся логіка запиту перенесена до репозиторію
        return $this->repository->findPaginatedAndFiltered($filters, $limit, $page);
    }

    // --- CRUD операції без бізнес-логіки ---

    public function getAll(): array
    {
        return $this->repository->findAll();
    }

    public function getById(int $id): ?Dormitory
    {
        return $this->repository->find($id);
    }

    public function delete(Dormitory $dormitory): void
    {
        $this->entityManager->remove($dormitory);
        $this->entityManager->flush();
    }
}