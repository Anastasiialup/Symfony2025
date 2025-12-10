<?php

namespace App\Service;

use App\Entity\Room;
use App\Repository\RoomRepository;
use Doctrine\ORM\EntityManagerInterface;

class RoomService
{
    private EntityManagerInterface $entityManager;
    private RoomRepository $repository;

    public function __construct(EntityManagerInterface $entityManager, RoomRepository $repository)
    {
        $this->entityManager = $entityManager;
        $this->repository = $repository;
    }

    /**
     * Створює та зберігає нову кімнату.
     */
    public function create(Room $room): Room
    {
        $this->entityManager->persist($room);
        $this->entityManager->flush();
        return $room;
    }

    /**
     * Повертає список усіх кімнат.
     */
    public function getAll(): array
    {
        return $this->repository->findAll();
    }

    /**
     * Повертає кімнату за ID.
     */
    public function getById(int $id): ?Room
    {
        return $this->repository->find($id);
    }

    /**
     * Оновлює кімнату.
     */
    public function update(Room $room): Room
    {
        $this->entityManager->flush();
        return $room;
    }

    /**
     * Видаляє кімнату.
     */
    public function delete(Room $room): void
    {
        $this->entityManager->remove($room);
        $this->entityManager->flush();
    }
}