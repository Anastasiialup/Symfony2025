<?php

namespace App\Controller;

use App\Service\StudentService;
use App\Service\ValidatorService; // Припустимо, що ваш валідатор називається ValidatorService
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

#[Route('/api/students')]
class StudentController extends AbstractController
{
    // Прибрано залежність від RoomService, оскільки StudentService буде її використовувати.
    public function __construct(
        private StudentService $studentService,
        private ValidatorService $validatorService
    ) {}

    #[Route('', name: 'student_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $students = $this->studentService->getAll();
        // Припускаємо, що StudentService повертає масив, або використовуємо Serializer,
        // як у вихідному коді, але для простоти CRUD-операцій залишимо це.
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
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        try {
            // Тепер ми передаємо $data, а не сутність $student.
            // StudentService створить сутність і знайде Room.
            $newStudent = $this->studentService->createFromData($data);

            return $this->json($newStudent, Response::HTTP_CREATED, [], ['groups' => 'student:read']);
        } catch (Throwable $e) {
            // Обробка помилок, включаючи NotFoundHttpException з сервісу
            $statusCode = $e->getCode() === Response::HTTP_NOT_FOUND ? Response::HTTP_NOT_FOUND : Response::HTTP_INTERNAL_SERVER_ERROR;

            return $this->json(['message' => 'Could not create Student.', 'error' => $e->getMessage()], $statusCode);
        }
    }

    #[Route('/{id}', name: 'student_edit', methods: ['PUT', 'PATCH'])]
    public function edit(int $id, Request $request): JsonResponse
    {
        $data = $request->toArray();
        // В оригіналі була повна валідація, але для PUT/PATCH слід використовувати часткову.
        // Припустимо, що validateStudent підтримує часткову валідацію, як StaffValidator.
        $errors = $this->validatorService->validateStudent($data, true);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        $student = $this->studentService->getById($id);
        if (!$student) {
            return $this->json(['message' => 'Student not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            // Делегування оновлення сервісу. Сервіс сам вирішує, які поля оновити.
            $updatedStudent = $this->studentService->updateFromData($student, $data);

            return $this->json($updatedStudent, Response::HTTP_OK, [], ['groups' => 'student:read']);
        } catch (Throwable $e) {
            $statusCode = $e->getCode() === Response::HTTP_NOT_FOUND ? Response::HTTP_NOT_FOUND : Response::HTTP_INTERNAL_SERVER_ERROR;
            return $this->json(['message' => 'Could not update Student.', 'error' => $e->getMessage()], $statusCode);
        }
    }

    #[Route('/{id}', name: 'student_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $student = $this->studentService->getById($id);

        if (!$student) {
            return $this->json(['message' => 'Student not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            $this->studentService->delete($student);
            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not delete Student.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}