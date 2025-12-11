<?php

namespace App\Service;

use App\Entity\MaintenanceRequest;
use App\Repository\MaintenanceRequestRepository;
use App\Repository\RoomRepository;
use App\Repository\StudentRepository;
use App\Repository\StaffRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use InvalidArgumentException;
use Exception;

class MaintenanceRequestService
{
    private const ALLOWED_STATUSES = [
        MaintenanceRequest::STATUS_PENDING,
        MaintenanceRequest::STATUS_IN_PROGRESS,
        MaintenanceRequest::STATUS_COMPLETED,
        MaintenanceRequest::STATUS_CANCELLED
    ];

    public function __construct(
        private EntityManagerInterface $em,
        private MaintenanceRequestRepository $requestRepository,
        private RoomRepository $roomRepository,
        private StudentRepository $studentRepository,
        private StaffRepository $staffRepository
    ) {}

    /**
     * Отримує пагінований та відфільтрований список запитів.
     *
     * @param array $filters Фільтри: ['status' => string|null, 'room_id' => int|null]
     * @param int $limit Максимальна кількість елементів на сторінці
     * @param int $page Номер сторінки (починаючи з 1)
     * @return array Масив з даними та метаінформацією про пагінацію
     */
    public function getPaginatedAndFiltered(array $filters, int $limit, int $page): array
    {
        if ($page < 1 || $limit < 1) {
            throw new InvalidArgumentException("Параметри пагінації (page, limit) мають бути більші за 0.");
        }

        // Логіка фільтрації
        $criteria = [];
        if (!empty($filters['status'])) {
            $status = strtoupper($filters['status']);
            if (!in_array($status, self::ALLOWED_STATUSES)) {
                throw new InvalidArgumentException("Недійсний статус: {$filters['status']}. Дозволені: " . implode(', ', self::ALLOWED_STATUSES));
            }
            $criteria['status'] = $status;
        }

        if (!empty($filters['room_id'])) {
            // Перевіряємо, чи існує кімната з таким ID, перш ніж фільтрувати
            if (!$this->roomRepository->find($filters['room_id'])) {
                // Якщо кімната не знайдена, повертаємо порожній результат, щоб не кидати помилку 404
                return [
                    'items' => [],
                    'totalItems' => 0,
                    'currentPage' => $page,
                    'totalPages' => 0,
                ];
            }
            $criteria['room'] = $filters['room_id'];
        }

        // Отримати загальну кількість записів, що відповідають критеріям
        $totalItems = $this->requestRepository->countByCriteria($criteria);
        $totalPages = (int) ceil($totalItems / $limit);

        // Перевірка на неіснуючу сторінку
        if ($totalItems > 0 && $page > $totalPages) {
            throw new NotFoundHttpException("Запитувана сторінка {$page} не існує.");
        }

        // Отримати фактичні дані
        $offset = ($page - 1) * $limit;
        $items = $this->requestRepository->findByCriteria($criteria, $limit, $offset);

        return [
            'items' => $items,
            'totalItems' => $totalItems,
            'currentPage' => $page,
            'totalPages' => $totalPages,
        ];
    }

    /**
     * Створює новий запит на обслуговування.
     *
     * @param array $data Дані для створення запиту
     * @return MaintenanceRequest
     */
    public function create(array $data): MaintenanceRequest
    {
        $request = new MaintenanceRequest();
        $request->setCreatedAt(new \DateTimeImmutable());

        $this->updateFields($request, $data);

        $this->em->persist($request);
        $this->em->flush();

        return $request;
    }

    /**
     * Оновлює існуючий запит на обслуговування.
     *
     * @param MaintenanceRequest $request Існуюча сутність
     * @param array $data Дані для оновлення
     * @return MaintenanceRequest
     */
    public function update(MaintenanceRequest $request, array $data): MaintenanceRequest
    {
        $this->updateFields($request, $data, true); // True для часткового оновлення

        $request->setUpdatedAt(new \DateTimeImmutable());
        $this->em->flush();

        return $request;
    }

    /**
     * Видаляє запит на обслуговування.
     *
     * @param MaintenanceRequest $request
     */
    public function delete(MaintenanceRequest $request): void
    {
        $this->em->remove($request);
        $this->em->flush();
    }

    /**
     * Загальна логіка оновлення полів та пов'язаних сутностей.
     *
     * @param MaintenanceRequest $request
     * @param array $data
     * @param bool $partial Чи це часткове оновлення (true для PUT/PATCH)
     * @throws NotFoundHttpException Якщо пов'язана сутність не знайдена
     * @throws InvalidArgumentException Якщо дані мають неправильний формат
     */
    private function updateFields(MaintenanceRequest $request, array $data, bool $partial = false): void
    {
        // 1. Пошук та встановлення пов'язаної кімнати (Room)
        if (isset($data['roomId'])) {
            $room = $this->roomRepository->find($data['roomId']);
            if (!$room) {
                throw new NotFoundHttpException("Кімната з ID {$data['roomId']} не знайдена.");
            }
            $request->setRoom($room);
        } elseif (!$partial && !$request->getRoom()) {
            // Для повного створення, якщо поле відсутнє і ще не встановлене
            throw new InvalidArgumentException("Поле 'roomId' є обов'язковим.");
        }

        // 2. Встановлення деталей
        if (isset($data['details'])) {
            $request->setDetails($data['details']);
        } elseif (!$partial && !$request->getDetails()) {
            throw new InvalidArgumentException("Поле 'details' є обов'язковим.");
        }

        // 3. Встановлення статусу
        if (isset($data['status'])) {
            $status = strtoupper($data['status']);
            if (!in_array($status, self::ALLOWED_STATUSES)) {
                throw new InvalidArgumentException("Недійсний статус: {$data['status']}. Дозволені: " . implode(', ', self::ALLOWED_STATUSES));
            }
            $request->setStatus($status);
        } else {
            // При створенні, якщо не вказано, встановлюємо статус PENDING
            if (!$partial && !$request->getStatus()) {
                $request->setStatus(MaintenanceRequest::STATUS_PENDING);
            }
        }

        // 4. Пошук та встановлення ініціатора (Student)
        if (isset($data['reportedByStudentId'])) {
            $student = $this->studentRepository->find($data['reportedByStudentId']);
            if (!$student) {
                throw new NotFoundHttpException("Студент з ID {$data['reportedByStudentId']} не знайдений.");
            }
            $request->setReportedByStudent($student);
        } else {
            // Це поле не є суворо обов'язковим для всіх запитів (можливо, подано черговим)
            $request->setReportedByStudent(null);
        }

        // 5. Пошук та встановлення призначеного працівника (Staff)
        if (isset($data['assignedToStaffId'])) {
            $staff = $this->staffRepository->find($data['assignedToStaffId']);
            if (!$staff) {
                throw new NotFoundHttpException("Працівник з ID {$data['assignedToStaffId']} не знайдений.");
            }
            $request->setAssignedToStaff($staff);
        } else {
            // Якщо ID працівника не надано, але це оновлення, ми його не чіпаємо.
            // Якщо це створення, залишаємо null.
            if (!$partial) {
                $request->setAssignedToStaff(null);
            }
        }

        // 6. Встановлення очікуваної дати завершення
        if (isset($data['expectedCompletionDate'])) {
            try {
                $date = new \DateTimeImmutable($data['expectedCompletionDate']);
                $request->setExpectedCompletionDate($date);
            } catch (Exception $e) {
                throw new InvalidArgumentException("Неправильний формат дати очікуваного завершення: {$data['expectedCompletionDate']}");
            }
        } elseif (!$partial) {
            $request->setExpectedCompletionDate(null);
        }

        // 7. Встановлення фактичної дати завершення
        if (isset($data['actualCompletionDate'])) {
            try {
                // Може бути null (якщо роботи ще не завершено) або дата
                $date = $data['actualCompletionDate'] ? new \DateTimeImmutable($data['actualCompletionDate']) : null;
                $request->setActualCompletionDate($date);
            } catch (Exception $e) {
                throw new InvalidArgumentException("Неправильний формат фактичної дати завершення: {$data['actualCompletionDate']}");
            }
        } elseif (!$partial) {
            $request->setActualCompletionDate(null);
        }
    }
}