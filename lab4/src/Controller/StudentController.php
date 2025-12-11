<?php

namespace App\Controller;

use App\Service\StudentService;
use App\Service\Validator\StudentValidator; // Використовуємо StudentValidator для узгодженості
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

#[Route('/api/students')]
class StudentController extends AbstractController
{
    // Припустимо, що ValidatorService називається StudentValidator для кращої семантики
    public function __construct(
        private StudentService $studentService,
        private StudentValidator $studentValidator // Змінено тип для узгодженості
    ) {}

    #[Route('', name: 'student_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        // 1. Отримання параметрів пагінації та фільтрації
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);

        $filters = [
            'room' => $request->query->get('room'),              // Фільтр за ID кімнати
            'lastName' => $request->query->get('lastName'),      // Фільтр за прізвищем
            'group' => $request->query->get('group'),            // Фільтр за навчальною групою
        ];

        try {
            // 2. Виклик методу сервісу для отримання пагінованих даних
            $data = $this->studentService->getPaginatedAndFiltered($filters, $limit, $page);

            // Повертаємо дані у вигляді JSON
            return $this->json($data, Response::HTTP_OK, [], ['groups' => 'student:read']);

        } catch (\InvalidArgumentException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (NotFoundHttpException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        } catch (Throwable $e) {
            error_log("Student index error: " . $e->getMessage());
            return $this->json(['message' => 'An error occurred while fetching students.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'student_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $student = $this->studentService->getById($id);

        if (!$student) {
            return $this->json(['message' => 'Student not found'], Response::HTTP_NOT_FOUND);
        }
        return $this->json($student, Response::HTTP_OK, [], ['groups' => 'student:read']);
    }

    #[Route('', name: 'student_new', methods: ['POST'])]
    public function new(Request $request): JsonResponse
    {
        $data = $request->toArray();
        $errors = $this->studentValidator->validateStudent($data); // Використовуємо StudentValidator

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        try {
            $newStudent = $this->studentService->createFromData($data);

            return $this->json($newStudent, Response::HTTP_CREATED, [], ['groups' => 'student:read']);
        } catch (NotFoundHttpException $e) {
            return $this->json(['message' => 'Could not create Student.', 'error' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        } catch (Throwable $e) {
            error_log("Student creation error: " . $e->getMessage());
            return $this->json(['message' => 'Could not create Student.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'student_edit', methods: ['PUT', 'PATCH'])]
    public function edit(int $id, Request $request): JsonResponse
    {
        $data = $request->toArray();
        $isPartial = $request->getMethod() === 'PATCH';
        $errors = $this->studentValidator->validateStudent($data, $isPartial); // Передаємо ознаку часткової валідації

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        $student = $this->studentService->getById($id);
        if (!$student) {
            return $this->json(['message' => 'Student not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            $updatedStudent = $this->studentService->updateFromData($student, $data);

            return $this->json($updatedStudent, Response::HTTP_OK, [], ['groups' => 'student:read']);
        } catch (NotFoundHttpException $e) {
            return $this->json(['message' => 'Could not update Student.', 'error' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        } catch (Throwable $e) {
            error_log("Student update error: " . $e->getMessage());
            return $this->json(['message' => 'Could not update Student.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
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
            error_log("Student deletion error: " . $e->getMessage());
            return $this->json(['message' => 'Could not delete Student.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}