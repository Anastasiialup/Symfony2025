<?php

namespace App\Service;

use App\Entity\Room;
use App\Repository\RoomRepository;
use App\Repository\DormitoryRepository; // Нова залежність
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use InvalidArgumentException;
use DateTimeImmutable;

class RoomService
{
    private EntityManagerInterface $entityManager;
    private RoomRepository $roomRepository;
    private DormitoryRepository $dormitoryRepository;

    public function __construct(
        EntityManagerInterface $entityManager,
        RoomRepository $roomRepository,
        DormitoryRepository $dormitoryRepository
    ) {
        $this->entityManager = $entityManager;
        $this->roomRepository = $roomRepository;
        $this->dormitoryRepository = $dormitoryRepository;
    }

    /**
     * Отримує пагінований та відфільтрований список кімнат.
     *
     * @param array $filters Фільтри: ['dormitoryId' => int|null, 'capacity' => int|null, 'status' => string|null]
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

        // 1. Фільтрація та валідація за ID гуртожитку
        if (!empty($filters['dormitoryId'])) {
            $dormitoryId = $filters['dormitoryId'];
            if (!$this->dormitoryRepository->find($dormitoryId)) {
                throw new NotFoundHttpException("Гуртожиток з ID {$dormitoryId} не знайдено.");
            }
            $criteria['dormitoryId'] = $dormitoryId;
        }

        // 2. Фільтрація та валідація за місткістю
        if (!empty($filters['capacity'])) {
            $criteria['capacity'] = (int) $filters['capacity'];
        }

        // 3. Фільтрація за статусом
        if (!empty($filters['status'])) {
            $criteria['status'] = $filters['status'];
        }

        // Отримати загальну кількість записів за критеріями
        $totalItems = $this->roomRepository->countByCriteria($criteria);
        $totalPages = (int) ceil($totalItems / $limit);

        // Перевірка на неіснуючу сторінку
        if ($totalItems > 0 && $page > $totalPages) {
            throw new NotFoundHttpException("Запитувана сторінка {$page} не існує.");
        }

        // Отримати фактичні дані
        $offset = ($page - 1) * $limit;
        $items = $this->roomRepository->findByCriteria($criteria, $limit, $offset);

        return [
            'items' => $items,
            'totalItems' => $totalItems,
            'currentPage' => $page,
            'totalPages' => $totalPages,
        ];
    }

    /**
     * Створює об'єкт Room на основі даних із запиту.
     * @param array<string, mixed> $data
     */
    public function createFromRequestData(array $data): Room
    {
        return $this->updateFields(new Room(), $data, false);
    }

    /**
     * Оновлює існуючий об'єкт Room.
     * @param array<string, mixed> $data
     */
    public function updateFromRequestData(Room $room, array $data): Room
    {
        // Використовуємо updateFields для часткового оновлення
        return $this->updateFields($room, $data, true);
    }

    /**
     * Загальна логіка оновлення полів та пов'язаних сутностей.
     * * @param Room $room Сутність, яку потрібно оновити
     * @param array $data Дані для оновлення. Очікується 'dormitoryId', 'room_number', 'type' (статус), 'price_per_month', 'capacity'.
     * @param bool $partial Чи це часткове оновлення (true для PUT/PATCH)
     * @return Room
     * @throws NotFoundHttpException Якщо пов'язана сутність не знайдена
     * @throws InvalidArgumentException Якщо дані мають неправильний формат або відсутні обов'язкові поля
     */
    private function updateFields(Room $room, array $data, bool $partial): Room
    {
        // 1. Dormitory (Очікуємо dormitoryId у вхідних даних)
        if (isset($data['dormitoryId'])) {
            $dormitory = $this->dormitoryRepository->find($data['dormitoryId']);
            if (!$dormitory) {
                throw new NotFoundHttpException("Гуртожиток з ID {$data['dormitoryId']} не знайдено.");
            }
            $room->setDormitory($dormitory);
        } elseif (!$partial && $room->getDormitory() === null) {
            throw new InvalidArgumentException("Поле 'dormitoryId' є обов'язковим.");
        }

        // 2. Номер кімнати
        if (isset($data['room_number'])) {
            $room->setNumber($data['room_number']);
        } elseif (!$partial && $room->getNumber() === null) {
            throw new InvalidArgumentException("Поле 'room_number' є обов'язковим.");
        }

        // 3. Статус (відповідно до вхідного поля 'type' з оригінального сервісу)
        if (isset($data['type'])) {
            $room->setStatus($data['type']);
        } elseif (!$partial && $room->getStatus() === null) {
            throw new InvalidArgumentException("Поле 'type' (статус) є обов'язковим.");
        }

        // 4. Ціна за місяць
        if (isset($data['price_per_month'])) {
            // Приводимо до рядка, як було в оригінальному сервісі
            $room->setPricePerMonth((string)$data['price_per_month']);
        } elseif (!$partial && $room->getPricePerMonth() === null) {
            $room->setPricePerMonth('0.0');
        }

        // 5. Місткість
        if (isset($data['capacity'])) {
            $room->setCapacity((int) $data['capacity']);
        } elseif (!$partial && $room->getCapacity() === null) {
            $room->setCapacity(1);
        }

        if (!$partial) {
            $this->entityManager->persist($room);
        }
        $this->entityManager->flush();

        return $room;
    }

    public function getAll(): array
    {
        return $this->roomRepository->findAll();
    }

    public function getById(int $id): ?Room
    {
        return $this->roomRepository->find($id);
    }

    public function delete(Room $room): void
    {
        $this->entityManager->remove($room);
        $this->entityManager->flush();
    }
}