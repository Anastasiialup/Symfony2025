<?php

namespace App\Service;

use App\Entity\Student;
use App\Repository\StudentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use DateTimeImmutable;
use InvalidArgumentException;

class StudentService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private StudentRepository $studentRepository,
        // Припускаємо, що RoomService існує для роботи зі зв'язками
        private RoomService $roomService
    ) {}

    /**
     * Повертає всіх студентів. (Залишено для зворотної сумісності)
     *
     * @return Student[]
     */
    public function getAll(): array
    {
        return $this->studentRepository->findAll();
    }

    /**
     * Отримує пагінований та відфільтрований список студентів.
     *
     * @param array $filters Фільтри: ['room' => int|null, 'lastName' => string|null, 'group' => string|null]
     * @param int $limit Максимальна кількість елементів на сторінці
     * @param int $page Номер сторінки (починаючи з 1)
     * @return array Масив з даними та метаінформацією про пагінацію
     * @throws InvalidArgumentException Якщо параметри пагінації недійсні
     * @throws NotFoundHttpException Якщо пов'язана сутність не знайдена або запитувана сторінка не існує
     */
    public function getPaginatedAndFiltered(array $filters, int $limit, int $page): array
    {
        if ($page < 1 || $limit < 1) {
            throw new InvalidArgumentException("Параметри пагінації (page, limit) мають бути більші за 0.");
        }

        $criteria = [];

        // 1. Фільтрація та валідація за ID кімнати (перевіряємо, чи існує кімната, якщо фільтр задано)
        if (!empty($filters['room'])) {
            $roomId = (int) $filters['room'];
            if (!$this->roomService->getById($roomId)) {
                throw new NotFoundHttpException("Кімнату з ID {$roomId} не знайдено.");
            }
            $criteria['room'] = $roomId;
        }

        // 2. Фільтрація за прізвищем
        if (!empty($filters['lastName'])) {
            $criteria['lastName'] = $filters['lastName'];
        }

        // 3. Фільтрація за навчальною групою
        // Припускаємо, що поле 'group' відповідає полю у репозиторії
        if (!empty($filters['group'])) {
            $criteria['group'] = $filters['group'];
        }

        // Отримати загальну кількість записів за критеріями
        $totalItems = $this->studentRepository->countByCriteria($criteria);
        $totalPages = (int) ceil($totalItems / $limit);

        // Перевірка на неіснуючу сторінку
        if ($totalItems > 0 && $page > $totalPages) {
            throw new NotFoundHttpException("Запитувана сторінка {$page} не існує.");
        }

        // Отримати фактичні дані
        $offset = ($page - 1) * $limit;
        $items = $this->studentRepository->findByCriteria($criteria, $limit, $offset);

        return [
            'items' => $items,
            'totalItems' => $totalItems,
            'currentPage' => $page,
            'totalPages' => $totalPages,
        ];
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

        // Встановлюємо дату створення
        if (method_exists($student, 'setCreatedAt')) {
            $student->setCreatedAt(new DateTimeImmutable());
        }

        // Оновлюємо та зберігаємо
        return $this->updateAndSaveStudent($student, $data, false);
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
        // Встановлюємо дату оновлення
        if (method_exists($student, 'setUpdatedAt')) {
            $student->setUpdatedAt(new DateTimeImmutable());
        }

        // Оновлюємо та зберігаємо
        return $this->updateAndSaveStudent($student, $data, true);
    }

    /**
     * Загальна логіка оновлення полів та збереження сутності студента.
     *
     * @param Student $student
     * @param array $data
     * @param bool $isPartial Чи це часткове оновлення (PATCH)
     * @return Student
     * @throws NotFoundHttpException
     * @throws Throwable
     */
    private function updateAndSaveStudent(Student $student, array $data, bool $isPartial): Student
    {
        // 1. Оновлення кімнати (Room)
        if (isset($data['room'])) {
            $room = $this->roomService->getById($data['room']);
            if (!$room) {
                throw new NotFoundHttpException('Room with ID ' . $data['room'] . ' not found.', null, Response::HTTP_NOT_FOUND);
            }
            $student->setRoom($room);
        } elseif (array_key_exists('room', $data) && $data['room'] === null) {
            // Дозволити прибрати кімнату, якщо явно передано null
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

        // Припускаємо, що у сутності є метод setStudentGroup
        if (isset($data['group'])) {
            if (method_exists($student, 'setStudentGroup')) {
                $student->setStudentGroup($data['group']);
            }
        }

        if (isset($data['date_of_birth'])) {
            $student->setDateOfBirth(new \DateTimeImmutable($data['date_of_birth']));
        } elseif (array_key_exists('date_of_birth', $data) && $data['date_of_birth'] === null) {
            $student->setDateOfBirth(null);
        }

        try {
            if (!$isPartial) {
                // Тільки persist для нових сутностей
                $this->entityManager->persist($student);
            }
            // flush для збереження змін (як нових, так і оновлених)
            $this->entityManager->flush();
        } catch (Throwable $e) {
            throw new \RuntimeException('Failed to save student: ' . $e->getMessage(), 500, $e);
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
}