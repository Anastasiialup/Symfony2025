<?php

namespace App\Service;

use App\Entity\Room;
use App\Repository\RoomRepository;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;

class RoomService
{
    private EntityManagerInterface $entityManager;
    private RoomRepository $repository;
    private DormitoryService $dormitoryService;

    public function __construct(
        EntityManagerInterface $entityManager,
        RoomRepository $repository,
        DormitoryService $dormitoryService
    ) {
        $this->entityManager = $entityManager;
        $this->repository = $repository;
        $this->dormitoryService = $dormitoryService;
    }

    /**
     * Створює об'єкт Room на основі даних із запиту.
     * @param array<string, mixed> $data
     */
    public function createFromRequestData(array $data): Room
    {
        $dormitory = $this->dormitoryService->getById($data['dormitory']);
        if (!$dormitory) {
            throw new InvalidArgumentException('Dormitory not found with provided ID.');
        }

        $room = new Room();
        $room->setDormitory($dormitory);

        // Встановлення полів
        $room->setNumber($data['room_number']);
        $room->setStatus($data['type']); // Assuming 'type' maps to 'status'
        $room->setPricePerMonth((string)($data['price_per_month'] ?? '0.0'));
        $room->setCapacity($data['capacity'] ?? 1);

        $this->entityManager->persist($room);
        $this->entityManager->flush();

        return $room;
    }

    /**
     * Оновлює існуючий об'єкт Room.
     * @param array<string, mixed> $data
     */
    public function updateFromRequestData(Room $room, array $data): Room
    {
        if (isset($data['dormitory'])) {
            $dormitory = $this->dormitoryService->getById($data['dormitory']);
            if (!$dormitory) {
                throw new InvalidArgumentException('Dormitory not found with provided ID.');
            }
            $room->setDormitory($dormitory);
        }

        if (isset($data['room_number'])) {
            $room->setNumber($data['room_number']);
        }
        if (isset($data['type'])) {
            $room->setStatus($data['type']);
        }
        if (isset($data['price_per_month'])) {
            $room->setPricePerMonth((string)$data['price_per_month']);
        }
        if (isset($data['capacity'])) {
            $room->setCapacity($data['capacity']);
        }

        $this->entityManager->flush();
        return $room;
    }

    // ... інші CRUD методи (getAll, getById, delete) ...
    public function getAll(): array
    {
        return $this->repository->findAll();
    }

    public function getById(int $id): ?Room
    {
        return $this->repository->find($id);
    }

    public function delete(Room $room): void
    {
        $this->entityManager->remove($room);
        $this->entityManager->flush();
    }
}