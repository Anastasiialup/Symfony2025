<?php

namespace App\Service;

use App\Entity\Student;
use App\Repository\StudentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use DateTimeImmutable;

class StudentService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private StudentRepository $studentRepository,
        private RoomService $roomService
    ) {}

    /**
     * Повертає всіх студентів.
     *
     * @return Student[]
     */
    public function getAll(): array
    {
        return $this->studentRepository->findAll();
    }

    /**
     * Повертає студента за ID.
     *
     * @param int $id
     * @return Student|null
     */
    public function getById(int $id): ?Student
    {
        return $this->studentRepository->find($id);
    }

    /**
     * Створює нового студента з сирих даних.
     *
     * @param array $data Дані, що містять ID кімнати.
     * @return Student
     * @throws NotFoundHttpException|Throwable
     */
    public function createFromData(array $data): Student
    {
        $student = new Student();

        // 1. Пошук кімнати (Room)
        if (isset($data['room'])) {
            $room = $this->roomService->getById($data['room']);
            if (!$room) {
                // Використовуємо 404 для відсутності зв'язаної сутності, яка має бути знайдена
                throw new NotFoundHttpException('Room with ID ' . $data['room'] . ' not found.', null, Response::HTTP_NOT_FOUND);
            }
            $student->setRoom($room);
        }

        // 2. Встановлення інших полів
        $student->setFirstName($data['first_name']);
        $student->setLastName($data['last_name']);
        $student->setEmail($data['email']);
        $student->setPhone($data['phone'] ?? null);

        if (isset($data['date_of_birth'])) {
            $student->setDateOfBirth(new \DateTimeImmutable($data['date_of_birth']));
        }
        if (method_exists($student, 'setCreatedAt')) {
            $student->setCreatedAt(new DateTimeImmutable());
        }

        try {
            $this->entityManager->persist($student);
            $this->entityManager->flush();
        } catch (Throwable $e) {
            throw new \RuntimeException('Failed to create student: ' . $e->getMessage(), 500, $e);
        }

        return $student;
    }

    /**
     * Оновлює існуючого студента з сирих даних.
     *
     * @param Student $student Існуюча сутність.
     * @param array $data Дані для оновлення.
     * @return Student
     * @throws NotFoundHttpException|Throwable
     */
    public function updateFromData(Student $student, array $data): Student
    {
        // 1. Оновлення кімнати (Room)
        if (isset($data['room'])) {
            $room = $this->roomService->getById($data['room']);
            if (!$room) {
                throw new NotFoundHttpException('Room with ID ' . $data['room'] . ' not found.', null, Response::HTTP_NOT_FOUND);
            }
            $student->setRoom($room);
        } elseif (array_key_exists('room', $data) && $data['room'] === null) {
            // Дозволити прибрати кімнату
            $student->setRoom(null);
        }

        // 2. Оновлення інших полів
        if (isset($data['first_name'])) {
            $student->setFirstName($data['first_name']);
        }
        if (isset($data['last_name'])) {
            $student->setLastName($data['last_name']);
        }
        if (isset($data['email'])) {
            $student->setEmail($data['email']);
        }
        if (isset($data['phone'])) {
            $student->setPhone($data['phone']);
        } elseif (array_key_exists('phone', $data) && $data['phone'] === null) {
            $student->setPhone(null);
        }

        if (isset($data['date_of_birth'])) {
            $student->setDateOfBirth(new \DateTimeImmutable($data['date_of_birth']));
        } elseif (array_key_exists('date_of_birth', $data) && $data['date_of_birth'] === null) {
            $student->setDateOfBirth(null);
        }

        if (method_exists($student, 'setUpdatedAt')) {
            $student->setUpdatedAt(new DateTimeImmutable());
        }

        try {
            $this->entityManager->flush();
        } catch (Throwable $e) {
            throw new \RuntimeException('Failed to update student: ' . $e->getMessage(), 500, $e);
        }

        return $student;
    }

    /**
     * Видаляє студента.
     *
     * @param Student $student
     */
    public function delete(Student $student): void
    {
        $this->entityManager->remove($student);
        $this->entityManager->flush();
    }

    // Залишаємо старий метод update, але він більше не використовується контролером
    public function update(Student $student): Student
    {
        // Цей метод можна використовувати, якщо хтось інший оновлює сутність Student напряму
        $this->entityManager->flush();
        return $student;
    }

    // Залишаємо старий метод create, але він більше не використовується контролером
    public function create(Student $student): Student
    {
        // Цей метод можна використовувати, якщо хтось інший створює сутність Student напряму
        $this->entityManager->persist($student);
        $this->entityManager->flush();
        return $student;
    }
}