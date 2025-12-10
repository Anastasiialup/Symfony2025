<?php

namespace App\Controller;

use App\Entity\Student;
use App\Service\StudentService;
use App\Service\RoomService;
use App\Service\ValidatorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

#[Route('/api/students')]
class StudentController extends AbstractController
{
    public function __construct(
        private StudentService $studentService,
        private ValidatorService $validatorService,
        private RoomService $roomService
    ) {}

    #[Route('', name: 'student_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $students = $this->studentService->getAll();
        return $this->json($students, 200, [], ['groups' => 'student:read']);
    }

    #[Route('/{id}', name: 'student_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $student = $this->studentService->getById($id);

        if (!$student) {
            return $this->json(['message' => 'Student not found'], 404);
        }
        return $this->json($student, 200, [], ['groups' => 'student:read']);
    }

    #[Route('', name: 'student_new', methods: ['POST'])]
    public function new(Request $request): JsonResponse
    {
        $data = $request->toArray();
        $errors = $this->validatorService->validateStudent($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], 400);
        }

        try {
            $student = new Student();

            $student->setFirstName($data['first_name']);
            $student->setLastName($data['last_name']);

            $student->setEmail($data['email']);
            $student->setPhone($data['phone'] ?? null);

            if (isset($data['date_of_birth'])) {
                $student->setDateOfBirth(new \DateTime($data['date_of_birth']));
            }

            if (isset($data['room'])) {
                $room = $this->roomService->getById($data['room']);
                if (!$room) {
                    return $this->json(['message' => 'Invalid Room ID.'], 400);
                }
                $student->setRoom($room);
            }

            $newStudent = $this->studentService->create($student);

            return $this->json($newStudent, 201, [], ['groups' => 'student:read']);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not create Student.', 'error' => $e->getMessage()], 500);
        }
    }

    #[Route('/{id}', name: 'student_edit', methods: ['PUT'])]
    public function edit(int $id, Request $request): JsonResponse
    {
        $data = $request->toArray();
        $errors = $this->validatorService->validateStudent($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], 400);
        }

        $student = $this->studentService->getById($id);
        if (!$student) {
            return $this->json(['message' => 'Student not found'], 404);
        }

        try {
            $student->setFirstName($data['first_name'] ?? $student->getFirstName());
            $student->setLastName($data['last_name'] ?? $student->getLastName());
            $student->setEmail($data['email'] ?? $student->getEmail());
            $student->setPhone($data['phone'] ?? $student->getPhone());

            if (isset($data['date_of_birth'])) {
                $student->setDateOfBirth(new \DateTime($data['date_of_birth']));
            }

            if (isset($data['room'])) {
                $room = $this->roomService->getById($data['room']);
                if (!$room) {
                    return $this->json(['message' => 'Invalid Room ID.'], 400);
                }
                $student->setRoom($room);
            }

            $updatedStudent = $this->studentService->update($student);

            return $this->json($updatedStudent, 200, [], ['groups' => 'student:read']);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not update Student.', 'error' => $e->getMessage()], 500);
        }
    }

    #[Route('/{id}', name: 'student_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $student = $this->studentService->getById($id);

        if (!$student) {
            return $this->json(['message' => 'Student not found'], 404);
        }

        try {
            $this->studentService->delete($student);
            return new JsonResponse(null, 204);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not delete Student.', 'error' => $e->getMessage()], 500);
        }
    }
}