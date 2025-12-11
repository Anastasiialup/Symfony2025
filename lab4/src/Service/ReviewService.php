<?php

namespace App\Service;

use App\Entity\Review;
use App\Repository\ReviewRepository;
use App\Repository\StudentRepository; // Потрібен для валідації ID
use App\Repository\DormitoryRepository; // Потрібен для валідації ID
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use InvalidArgumentException;
use DateTimeImmutable;

class ReviewService
{
    private EntityManagerInterface $entityManager;
    private ReviewRepository $reviewRepository;
    private StudentRepository $studentRepository;
    private DormitoryRepository $dormitoryRepository;

    /**
     * Конструктор, який тепер приймає репозиторії для прямого пошуку/валідації
     * пов'язаних сутностей замість повних сервісів.
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        ReviewRepository $reviewRepository,
        // Ін'єктуємо репозиторії для прямого доступу до сутностей
        StudentRepository $studentRepository,
        DormitoryRepository $dormitoryRepository
    ) {
        $this->entityManager = $entityManager;
        $this->reviewRepository = $reviewRepository;
        $this->studentRepository = $studentRepository;
        $this->dormitoryRepository = $dormitoryRepository;
    }

    /**
     * Отримує пагінований та відфільтрований список відгуків.
     *
     * @param array $filters Фільтри: ['dormitoryId' => int|null, 'studentId' => int|null, 'rating' => int|null]
     * @param int $limit Максимальна кількість елементів на сторінці
     * @param int $page Номер сторінки (починаючи з 1)
     * @return array Масив з даними та метаінформацією про пагінацію
     * @throws InvalidArgumentException Якщо параметри пагінації недійсні або рейтинг недійсний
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

        // 2. Фільтрація та валідація за ID студента
        if (!empty($filters['studentId'])) {
            $studentId = $filters['studentId'];
            if (!$this->studentRepository->find($studentId)) {
                throw new NotFoundHttpException("Студента з ID {$studentId} не знайдено.");
            }
            $criteria['studentId'] = $studentId;
        }

        // 3. Фільтрація та валідація за рейтингом
        if (!empty($filters['rating'])) {
            $rating = (int) $filters['rating'];
            if ($rating < 1 || $rating > 5) {
                throw new InvalidArgumentException("Рейтинг має бути числом від 1 до 5.");
            }
            $criteria['rating'] = $rating;
        }

        // Отримати загальну кількість записів за критеріями
        $totalItems = $this->reviewRepository->countByCriteria($criteria);
        $totalPages = (int) ceil($totalItems / $limit);

        // Перевірка на неіснуючу сторінку
        if ($totalItems > 0 && $page > $totalPages) {
            throw new NotFoundHttpException("Запитувана сторінка {$page} не існує.");
        }

        // Отримати фактичні дані
        $offset = ($page - 1) * $limit;
        $items = $this->reviewRepository->findByCriteria($criteria, $limit, $offset);

        return [
            'items' => $items,
            'totalItems' => $totalItems,
            'currentPage' => $page,
            'totalPages' => $totalPages,
        ];
    }

    /**
     * Створює об'єкт Review на основі даних із запиту.
     * @param array<string, mixed> $data
     */
    public function createFromRequestData(array $data): Review
    {
        // Вся логіка створення та встановлення зв'язків знаходиться в updateFields
        return $this->updateFields(new Review(), $data, false);
    }

    /**
     * Оновлює існуючий об'єкт Review.
     * @param array<string, mixed> $data
     */
    public function updateFromRequestData(Review $review, array $data): Review
    {
        // 1. Оновлення полів
        $updatedReview = $this->updateFields($review, $data, true);

        // 2. Оновлення дати оновлення
        $updatedReview->setUpdatedAt(new DateTimeImmutable());
        $this->entityManager->flush();
        return $updatedReview;
    }

    /**
     * Загальна логіка оновлення полів та пов'язаних сутностей.
     *
     * @param Review $review Сутність, яку потрібно оновити
     * @param array $data Дані для оновлення
     * @param bool $partial Чи це часткове оновлення (true для PUT/PATCH)
     * @return Review
     * @throws NotFoundHttpException Якщо пов'язана сутність не знайдена
     * @throws InvalidArgumentException Якщо дані мають неправильний формат або відсутні обов'язкові поля
     */
    private function updateFields(Review $review, array $data, bool $partial): Review
    {
        // Примітка: для роботи з ID використовуємо ключі 'studentId' та 'dormitoryId',
        // оскільки в контролері ми працюємо з JSON-даними, які зручніше передавати як ID.

        // 1. Student
        if (isset($data['studentId'])) {
            $student = $this->studentRepository->find($data['studentId']);
            if (!$student) {
                throw new NotFoundHttpException("Студента з ID {$data['studentId']} не знайдено.");
            }
            $review->setStudent($student);
        } elseif (!$partial && $review->getStudent() === null) {
            throw new InvalidArgumentException("Поле 'studentId' є обов'язковим.");
        }

        // 2. Dormitory
        if (isset($data['dormitoryId'])) {
            $dormitory = $this->dormitoryRepository->find($data['dormitoryId']);
            if (!$dormitory) {
                throw new NotFoundHttpException("Гуртожиток з ID {$data['dormitoryId']} не знайдено.");
            }
            $review->setDormitory($dormitory);
        } elseif (!$partial && $review->getDormitory() === null) {
            throw new InvalidArgumentException("Поле 'dormitoryId' є обов'язковим.");
        }

        // 3. Rating
        if (isset($data['rating'])) {
            $rating = (int) $data['rating'];
            if ($rating < 1 || $rating > 5) {
                throw new InvalidArgumentException("Рейтинг має бути числом від 1 до 5.");
            }
            $review->setRating($rating);
        } elseif (!$partial && $review->getRating() === null) {
            throw new InvalidArgumentException("Поле 'rating' є обов'язковим.");
        }

        // 4. Comment (Необов'язкове)
        if (array_key_exists('comment', $data)) {
            $review->setComment($data['comment']);
        }

        // 5. Creation date (Тільки для нового)
        if (!$partial && $review->getCreatedAt() === null) {
            $review->setCreatedAt(new DateTimeImmutable());
        }

        if (!$partial) {
            $this->entityManager->persist($review);
        }
        $this->entityManager->flush();

        return $review;
    }

    /**
     * Попередній метод getAll тепер не використовується в контролері,
     * але залишаємо його для повноти.
     */
    public function getAll(): array
    {
        return $this->reviewRepository->findAll();
    }

    public function getById(int $id): ?Review
    {
        return $this->reviewRepository->find($id);
    }

    public function delete(Review $review): void
    {
        $this->entityManager->remove($review);
        $this->entityManager->flush();
    }
}