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
        $staff = new Staff();
        // Встановлюємо дату створення, якщо метод існує.
        if (method_exists($staff, 'setCreatedAt')) {
            $staff->setCreatedAt(new DateTimeImmutable());
        }

        return $this->updateFields($staff, $data, false);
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
        // Встановлюємо дату оновлення, якщо метод існує.
        if (method_exists($staff, 'setUpdatedAt')) {
            $staff->setUpdatedAt(new DateTimeImmutable());
        }

        return $this->updateFields($staff, $data, true);
    }

    /**
     * Загальна логіка для створення та оновлення полів сутності Staff.
     *
     * @param Staff $staff Сутність, яку потрібно оновити/створити
     * @param array $data Дані з запиту
     * @param bool $isPartial Чи це часткове оновлення (PATCH)
     * @return Staff
     * @throws NotFoundHttpException Якщо пов'язаний гуртожиток не знайдено.
     */
    private function updateFields(Staff $staff, array $data, bool $isPartial): Staff
    {
        // 1. Оновлення гуртожитку (dormitoryId)
        if (isset($data['dormitory'])) {
            $dormitory = $this->dormitoryRepository->find($data['dormitory']);
            if (!$dormitory) {
                throw new NotFoundHttpException('Dormitory with ID ' . $data['dormitory'] . ' not found.', null, Response::HTTP_NOT_FOUND);
            }
            $staff->setDormitory($dormitory);
        } elseif (!$isPartial && $staff->getDormitory() === null) {
            // Це не має траплятися, якщо валідатор працює правильно, але як захист
            throw new \InvalidArgumentException('Dormitory ID is required.');
        }

        // 2. Оновлення простих полів
        if (isset($data['firstName'])) {
            $staff->setFirstName($data['firstName']);
        } elseif (!$isPartial && $staff->getFirstName() === null) {
            throw new \InvalidArgumentException('First name is required.');
        }

        if (isset($data['lastName'])) {
            $staff->setLastName($data['lastName']);
        } elseif (!$isPartial && $staff->getLastName() === null) {
            throw new \InvalidArgumentException('Last name is required.');
        }

        // Поля, які можуть бути NULL
        if (isset($data['role'])) {
            $staff->setRole($data['role']);
        } elseif (!$isPartial && $staff->getRole() === null) {
            $staff->setRole(''); // Встановлюємо пусте значення або дефолт
        }

        if (isset($data['email'])) {
            $staff->setEmail($data['email']);
        }

        if (isset($data['phone'])) {
            $staff->setPhone($data['phone']);
        }

        // 3. Збереження
        if (!$isPartial) {
            $this->entityManager->persist($staff);
        }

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