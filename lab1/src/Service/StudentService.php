<?php

namespace App\Service;

use App\Entity\Student;
use App\Repository\StudentRepository;
use Doctrine\ORM\EntityManagerInterface;

class StudentService
{
    private EntityManagerInterface $entityManager;
    private StudentRepository $repository;

    public function __construct(EntityManagerInterface $entityManager, StudentRepository $repository)
    {
        $this->entityManager = $entityManager;
        $this->repository = $repository;
    }

    /**
     * Створює та зберігає нового студента.
     */
    public function create(Student $student): Student
    {
        // Можна додати логіку хешування пароля або відправки вітального email
        $this->entityManager->persist($student);
        $this->entityManager->flush();
        return $student;
    }

    /**
     * Повертає список усіх студентів.
     */
    public function getAll(): array
    {
        return $this->repository->findAll();
    }

    /**
     * Повертає студента за ID.
     */
    public function getById(int $id): ?Student
    {
        return $this->repository->find($id);
    }

    /**
     * Оновлює студента.
     */
    public function update(Student $student): Student
    {
        $this->entityManager->flush();
        return $student;
    }

    /**
     * Видаляє студента.
     */
    public function delete(Student $student): void
    {
        $this->entityManager->remove($student);
        $this->entityManager->flush();
    }
}