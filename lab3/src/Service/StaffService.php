<?php

namespace App\Service;

use App\Entity\Staff;
use App\Repository\StaffRepository;
use App\Repository\DormitoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use DateTimeImmutable;

class StaffService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private StaffRepository $staffRepository,
        private DormitoryRepository $dormitoryRepository
    ) {}

    /**
     * Повертає всіх співробітників.
     *
     * @return Staff[]
     */
    public function getAll(): array
    {
        return $this->staffRepository->findAll();
    }

    /**
     * Повертає співробітника за ID.
     *
     * @param int $id
     * @return Staff|null
     */
    public function getById(int $id): ?Staff
    {
        return $this->staffRepository->find($id);
    }

    /**
     * Створює нового співробітника з сирих даних.
     *
     * @param array $data Дані, що містять ID гуртожитку.
     * @return Staff
     * @throws NotFoundHttpException Якщо гуртожиток не знайдено.
     */
    public function create(array $data): Staff
    {
        if (!isset($data['dormitory'])) {
            throw new NotFoundHttpException('Dormitory ID is required.', null, Response::HTTP_NOT_FOUND);
        }

        // 1. Пошук гуртожитку за ID
        $dormitory = $this->dormitoryRepository->find($data['dormitory']);

        if (!$dormitory) {
            throw new NotFoundHttpException('Dormitory with ID ' . $data['dormitory'] . ' not found.', null, Response::HTTP_NOT_FOUND);
        }

        // 2. Створення та встановлення полів
        $staff = new Staff();
        $staff->setDormitory($dormitory);
        $staff->setFirstName($data['firstName']);
        $staff->setLastName($data['lastName']);
        $staff->setRole($data['role'] ?? null);
        $staff->setEmail($data['email'] ?? null);
        $staff->setPhone($data['phone'] ?? null);

        // Встановлення дати створення (ми припускаємо, що метод існує, оскільки Staff є Entity)
        $staff->setCreatedAt(new DateTimeImmutable());

        // 3. Збереження
        $this->entityManager->persist($staff);
        $this->entityManager->flush();

        return $staff;
    }

    /**
     * Оновлює існуючого співробітника з сирих даних.
     *
     * @param Staff $staff Існуюча сутність.
     * @param array $data Дані для оновлення.
     * @return Staff
     * @throws NotFoundHttpException Якщо гуртожиток не знайдено.
     */
    public function update(Staff $staff, array $data): Staff
    {
        // 1. Оновлення гуртожитку, якщо ID присутній
        if (isset($data['dormitory'])) {
            $dormitory = $this->dormitoryRepository->find($data['dormitory']);
            if (!$dormitory) {
                throw new NotFoundHttpException('Dormitory with ID ' . $data['dormitory'] . ' not found.', null, Response::HTTP_NOT_FOUND);
            }
            $staff->setDormitory($dormitory);
        }

        // 2. Оновлення простих полів
        if (isset($data['firstName'])) {
            $staff->setFirstName($data['firstName']);
        }
        if (isset($data['lastName'])) {
            $staff->setLastName($data['lastName']);
        }
        if (isset($data['role'])) {
            $staff->setRole($data['role']);
        }
        if (isset($data['email'])) {
            $staff->setEmail($data['email']);
        }
        if (isset($data['phone'])) {
            $staff->setPhone($data['phone']);
        }

        // Встановлення дати оновлення
        $staff->setUpdatedAt(new DateTimeImmutable());

        // 3. Збереження змін
        $this->entityManager->flush();

        return $staff;
    }

    /**
     * Видаляє співробітника.
     *
     * @param Staff $staff
     */
    public function delete(Staff $staff): void
    {
        $this->entityManager->remove($staff);
        $this->entityManager->flush();
    }
}