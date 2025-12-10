<?php

namespace App\Controller;

use App\Entity\Dormitory;
use App\Entity\Staff;
use App\Repository\DormitoryRepository;
use App\Repository\StaffRepository;
use App\Service\Validator\StaffValidator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/staff')]
class StaffController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private StaffValidator $staffValidator;
    private DormitoryRepository $dormitoryRepository;
    private StaffRepository $staffRepository;

    /**
     * @param EntityManagerInterface $entityManager Дозволяє зберігати та видаляти сутності.
     * @param StaffValidator $staffValidator Ваш кастомний сервіс валідації.
     * @param DormitoryRepository $dormitoryRepository Репозиторій для пошуку гуртожитків.
     * @param StaffRepository $staffRepository Репозиторій для пошуку співробітників.
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        StaffValidator $staffValidator,
        DormitoryRepository $dormitoryRepository,
        StaffRepository $staffRepository
    ) {
        $this->entityManager = $entityManager;
        $this->staffValidator = $staffValidator;
        $this->dormitoryRepository = $dormitoryRepository;
        $this->staffRepository = $staffRepository;
    }

    /**
     * Отримати список усіх співробітників.
     */
    #[Route('', name: 'staff_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $staffMembers = $this->staffRepository->findAll();

        // Серіалізація даних у JSON-формат
        $data = array_map(function (Staff $staff) {
            return [
                'id' => $staff->getId(),
                'dormitoryId' => $staff->getDormitory() ? $staff->getDormitory()->getId() : null,
                'firstName' => $staff->getFirstName(),
                'lastName' => $staff->getLastName(),
                'role' => $staff->getRole(),
                'email' => $staff->getEmail(),
                'phone' => $staff->getPhone(),
            ];
        }, $staffMembers);

        return new JsonResponse($data);
    }

    /**
     * Створити нового співробітника.
     */
    #[Route('', name: 'staff_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        // 1. Отримати та декодувати JSON-дані
        $requestData = json_decode($request->getContent(), true);

        // 2. Виконати валідацію даних
        $errors = $this->staffValidator->validate($requestData);

        if (!empty($errors)) {
            return new JsonResponse([
                'message' => 'Validation Failed',
                'errors' => $errors
            ], Response::HTTP_BAD_REQUEST);
        }

        // 3. Перевірити наявність гуртожитку
        /** @var Dormitory|null $dormitory */
        $dormitory = $this->dormitoryRepository->find($requestData['dormitory']);

        if (!$dormitory) {
            return new JsonResponse([
                'message' => 'Could not create Staff member.',
                'error' => 'Dormitory not found.'
            ], Response::HTTP_NOT_FOUND);
        }

        // 4. Створити нову сутність Staff та встановити її поля
        $staff = new Staff();
        $staff->setDormitory($dormitory);

        // *** ВИПРАВЛЕННЯ: Використання 'firstName' та 'lastName' (camelCase) ***
        // Це запобігає помилці "Undefined array key "first_name""
        $staff->setFirstName($requestData['firstName']);
        $staff->setLastName($requestData['lastName']);
        // ---------------------------------------------------------------------

        // Встановлення опціональних полів, використовуючи оператор об'єднання null (??) для безпеки
        $staff->setRole($requestData['role'] ?? null);
        $staff->setEmail($requestData['email'] ?? null);
        $staff->setPhone($requestData['phone'] ?? null);

        // 5. Зберегти в базу даних
        try {
            $this->entityManager->persist($staff);
            $this->entityManager->flush();

            return new JsonResponse([
                'message' => 'Staff member created successfully.',
                'id' => $staff->getId()
            ], Response::HTTP_CREATED);
        } catch (\Exception $e) {
            // Обробка помилок бази даних (наприклад, порушення унікальності)
            return new JsonResponse([
                'message' => 'Could not create Staff member.',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Оновити існуючого співробітника.
     */
    #[Route('/{id}', name: 'staff_update', methods: ['PUT', 'PATCH'])]
    public function update(Request $request, int $id): JsonResponse
    {
        /** @var Staff|null $staff */
        $staff = $this->staffRepository->find($id);

        if (!$staff) {
            return new JsonResponse(['message' => 'Staff member not found.'], Response::HTTP_NOT_FOUND);
        }

        $requestData = json_decode($request->getContent(), true);

        // Валідація (можливо, з іншими правилами для оновлення)
        $errors = $this->staffValidator->validate($requestData, true); // Припустимо, другий аргумент для часткового оновлення

        if (!empty($errors)) {
            return new JsonResponse([
                'message' => 'Validation Failed',
                'errors' => $errors
            ], Response::HTTP_BAD_REQUEST);
        }

        // Оновлення полів, лише якщо вони присутні в запиті
        if (isset($requestData['dormitory'])) {
            /** @var Dormitory|null $dormitory */
            $dormitory = $this->dormitoryRepository->find($requestData['dormitory']);
            if (!$dormitory) {
                return new JsonResponse(['message' => 'Dormitory not found.'], Response::HTTP_NOT_FOUND);
            }
            $staff->setDormitory($dormitory);
        }

        if (isset($requestData['firstName'])) {
            $staff->setFirstName($requestData['firstName']);
        }
        if (isset($requestData['lastName'])) {
            $staff->setLastName($requestData['lastName']);
        }
        if (isset($requestData['role'])) {
            $staff->setRole($requestData['role']);
        }
        if (isset($requestData['email'])) {
            $staff->setEmail($requestData['email']);
        }
        if (isset($requestData['phone'])) {
            $staff->setPhone($requestData['phone']);
        }

        try {
            $this->entityManager->flush();
            return new JsonResponse(['message' => 'Staff member updated successfully.'], Response::HTTP_OK);
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => 'Could not update Staff member.',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Видалити співробітника.
     */
    #[Route('/{id}', name: 'staff_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        /** @var Staff|null $staff */
        $staff = $this->staffRepository->find($id);

        if (!$staff) {
            return new JsonResponse(['message' => 'Staff member not found.'], Response::HTTP_NOT_FOUND);
        }

        try {
            $this->entityManager->remove($staff);
            $this->entityManager->flush();

            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => 'Could not delete Staff member.',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}