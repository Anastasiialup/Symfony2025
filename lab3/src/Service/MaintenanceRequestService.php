<?php

namespace App\Service;

use App\Entity\MaintenanceRequest;
use App\Entity\Room;
use App\Repository\MaintenanceRequestRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use DateTimeImmutable;

class MaintenanceRequestService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private MaintenanceRequestRepository $requestRepository,
        // Додаємо залежності для пошуку пов'язаних сутностей
        private RoomService $roomService,
        private StudentService $studentService,
        private StaffService $staffService
    ) {}

    /**
     * Знаходить усі запити на обслуговування.
     *
     * @return MaintenanceRequest[]
     */
    public function getAll(): array
    {
        return $this->requestRepository->findAll();
    }

    /**
     * Знаходить запит за ID.
     *
     * @param int $id
     * @return MaintenanceRequest|null
     */
    public function getById(int $id): ?MaintenanceRequest
    {
        return $this->requestRepository->find($id);
    }

    /**
     * Створює новий запит на обслуговування з даних, які містять ID пов'язаних сутностей.
     *
     * @param array $data Вхідні дані з контролера.
     * @return MaintenanceRequest
     * @throws NotFoundHttpException Якщо пов'язана сутність не знайдена.
     */
    public function create(array $data): MaintenanceRequest
    {
        // 1. Пошук обов'язкової кімнати
        // Припускається, що ID кімнати передається як 'room'
        if (!isset($data['room'])) {
            throw new NotFoundHttpException('Room ID is required to create a request.');
        }

        $room = $this->roomService->getById($data['room']);
        if (!$room) {
            throw new NotFoundHttpException('Room with ID ' . $data['room'] . ' not found.');
        }

        $maintenanceRequest = new MaintenanceRequest();
        $maintenanceRequest->setRoom($room);
        $maintenanceRequest->setDescription($data['description'] ?? ''); // Встановлюємо опис
        $maintenanceRequest->setStatus($data['status'] ?? 'pending'); // Встановлюємо статус за замовчуванням

        // 2. Пошук необов'язкового студента
        // Припускається, що ID студента передається як 'student'
        if (isset($data['student'])) {
            $student = $this->studentService->getById($data['student']);
            if (!$student) {
                throw new NotFoundHttpException('Student with ID ' . $data['student'] . ' not found.');
            }
            $maintenanceRequest->setStudent($student);
        }

        // 3. Пошук необов'язкового призначеного персоналу
        // Припускається, що ID персоналу передається як 'staffAssigned'
        if (isset($data['staffAssigned'])) {
            $staff = $this->staffService->getById($data['staffAssigned']);
            if (!$staff) {
                throw new NotFoundHttpException('Staff with ID ' . $data['staffAssigned'] . ' not found.');
            }
            $maintenanceRequest->setStaffAssigned($staff);
        }

        // Встановлення дати створення, якщо не встановлена (хоча Doctrine може це зробити автоматично)
        if (!$maintenanceRequest->getCreatedAt()) {
            $maintenanceRequest->setCreatedAt(new DateTimeImmutable());
        }

        $this->entityManager->persist($maintenanceRequest);
        $this->entityManager->flush();

        return $maintenanceRequest;
    }

    /**
     * Оновлює існуючий запит на обслуговування.
     *
     * @param MaintenanceRequest $maintenanceRequest Існуюча сутність, завантажена ParamConverter.
     * @param array $data Дані для оновлення.
     * @return MaintenanceRequest
     * @throws NotFoundHttpException Якщо пов'язана сутність не знайдена.
     */
    public function update(MaintenanceRequest $maintenanceRequest, array $data): MaintenanceRequest
    {
        // 1. Оновлення кімнати
        if (isset($data['room'])) {
            $room = $this->roomService->getById($data['room']);
            if (!$room) {
                throw new NotFoundHttpException('Room with ID ' . $data['room'] . ' not found.');
            }
            $maintenanceRequest->setRoom($room);
        }

        // 2. Оновлення простих полів
        if (isset($data['description'])) {
            $maintenanceRequest->setDescription($data['description']);
        }
        if (isset($data['status'])) {
            $maintenanceRequest->setStatus($data['status']);
        }

        // 3. Оновлення зв'язків (Student)
        if (isset($data['student'])) {
            $student = $this->studentService->getById($data['student']);
            if (!$student) {
                throw new NotFoundHttpException('Student with ID ' . $data['student'] . ' not found.');
            }
            $maintenanceRequest->setStudent($student);
        } elseif (array_key_exists('student', $data) && $data['student'] === null) {
            $maintenanceRequest->setStudent(null);
        }

        // 4. Оновлення зв'язків (StaffAssigned)
        if (isset($data['staffAssigned'])) {
            $staff = $this->staffService->getById($data['staffAssigned']);
            if (!$staff) {
                throw new NotFoundHttpException('Staff with ID ' . $data['staffAssigned'] . ' not found.');
            }
            $maintenanceRequest->setStaffAssigned($staff);
        } elseif (array_key_exists('staffAssigned', $data) && $data['staffAssigned'] === null) {
            $maintenanceRequest->setStaffAssigned(null);
        }


        // 5. Обробка дати вирішення
        if (isset($data['resolvedAt'])) {
            // Перевірка на null: якщо передано null, це очищає поле
            if ($data['resolvedAt'] === null) {
                $maintenanceRequest->setResolvedAt(null);
            } else {
                $maintenanceRequest->setResolvedAt(new DateTimeImmutable($data['resolvedAt']));
            }
        }

        // Встановлення дати оновлення, якщо вона існує у сутності
        if (method_exists($maintenanceRequest, 'setUpdatedAt')) {
            $maintenanceRequest->setUpdatedAt(new DateTimeImmutable());
        }

        $this->entityManager->flush();

        return $maintenanceRequest;
    }

    /**
     * Видаляє запит на обслуговування.
     *
     * @param MaintenanceRequest $maintenanceRequest
     */
    public function delete(MaintenanceRequest $maintenanceRequest): void
    {
        $this->entityManager->remove($maintenanceRequest);
        $this->entityManager->flush();
    }
}