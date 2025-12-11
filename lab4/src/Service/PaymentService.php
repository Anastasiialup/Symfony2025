<?php

namespace App\Service;

use App\Entity\Payment;
use App\Entity\Booking;
use App\Repository\PaymentRepository;
use App\Repository\BookingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use InvalidArgumentException;
use DateTimeImmutable;
use Exception;

/**
 * Service для керування логікою Payment (Платежі), включаючи CRUD,
 * пагінацію та фільтрацію.
 */
class PaymentService
{
    // Дозволені статуси платежу. Використовується для валідації та фільтрації.
    private const ALLOWED_STATUSES = [
        'PENDING', 'SUCCESSFUL', 'FAILED', 'REFUNDED'
    ];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private PaymentRepository $paymentRepository,
        private BookingRepository $bookingRepository // Потрібен для перевірки існування Booking
    ) {}

    /**
     * Знаходить платіж за ID.
     *
     * @param int $id
     * @return Payment|null
     */
    public function getById(int $id): ?Payment
    {
        return $this->paymentRepository->find($id);
    }

    /**
     * Отримує пагінований та відфільтрований список платежів.
     *
     * @param array $filters Фільтри: ['status' => string|null, 'bookingId' => int|null]
     * @param int $limit Максимальна кількість елементів на сторінці
     * @param int $page Номер сторінки (починаючи з 1)
     * @return array Масив з даними та метаінформацією про пагінацію
     * @throws InvalidArgumentException Якщо параметри пагінації недійсні або статус недійсний
     * @throws NotFoundHttpException Якщо бронювання для фільтрації не знайдено або запитувана сторінка не існує
     */
    public function getPaginatedAndFiltered(array $filters, int $limit, int $page): array
    {
        if ($page < 1 || $limit < 1) {
            throw new InvalidArgumentException("Параметри пагінації (page, limit) мають бути більші за 0.");
        }

        $criteria = [];

        // Фільтрація за статусом
        if (!empty($filters['status'])) {
            $status = strtoupper($filters['status']);
            if (!in_array($status, self::ALLOWED_STATUSES)) {
                throw new InvalidArgumentException("Недійсний статус: {$filters['status']}. Дозволені: " . implode(', ', self::ALLOWED_STATUSES));
            }
            $criteria['status'] = $status;
        }

        // Фільтрація за ID бронювання
        if (!empty($filters['bookingId'])) {
            $bookingId = $filters['bookingId'];
            // Перевіряємо, чи існує бронювання з таким ID перед фільтрацією
            if (!$this->bookingRepository->find($bookingId)) {
                throw new NotFoundHttpException("Бронювання з ID {$bookingId} не знайдено.");
            }
            // У репозиторії ми будемо використовувати цей ключ для фільтрації за об'єктом Booking
            $criteria['booking'] = $bookingId;
        }

        // Отримати загальну кількість записів за критеріями
        $totalItems = $this->paymentRepository->countByCriteria($criteria);
        $totalPages = (int) ceil($totalItems / $limit);

        // Перевірка на неіснуючу сторінку
        if ($totalItems > 0 && $page > $totalPages) {
            throw new NotFoundHttpException("Запитувана сторінка {$page} не існує.");
        }

        // Отримати фактичні дані
        $offset = ($page - 1) * $limit;
        $items = $this->paymentRepository->findByCriteria($criteria, $limit, $offset);

        return [
            'items' => $items,
            'totalItems' => $totalItems,
            'currentPage' => $page,
            'totalPages' => $totalPages,
        ];
    }

    /**
     * Створює новий платіж на основі даних запиту.
     *
     * @param array $data Дані, що містять bookingId, amount, method, paidAt, status.
     * @return Payment
     * @throws NotFoundHttpException
     * @throws InvalidArgumentException
     */
    public function createFromRequestData(array $data): Payment
    {
        $payment = new Payment();
        // Передаємо false, щоб переконатися, що всі обов'язкові поля для створення присутні
        $this->updateFields($payment, $data, false);

        $this->entityManager->persist($payment);
        $this->entityManager->flush();

        return $payment;
    }

    /**
     * Оновлює існуючий платіж.
     *
     * @param Payment $payment Існуюча сутність
     * @param array $data Дані для оновлення
     * @return Payment
     * @throws NotFoundHttpException
     * @throws InvalidArgumentException
     */
    public function updateFromRequestData(Payment $payment, array $data): Payment
    {
        // Передаємо true для часткового оновлення (PUT/PATCH), дозволяючи пропускати поля
        $this->updateFields($payment, $data, true);

        $payment->setUpdatedAt(new DateTimeImmutable());
        $this->entityManager->flush();

        return $payment;
    }

    /**
     * Видаляє платіж.
     *
     * @param Payment $payment
     */
    public function delete(Payment $payment): void
    {
        $this->entityManager->remove($payment);
        $this->entityManager->flush();
    }

    /**
     * Загальна логіка оновлення полів та пов'язаних сутностей.
     *
     * @param Payment $payment Сутність, яку потрібно оновити
     * @param array $data Дані для оновлення
     * @param bool $partial Чи це часткове оновлення (true для PUT/PATCH), де поля можна опустити
     * @throws NotFoundHttpException Якщо пов'язана сутність (Booking) не знайдена
     * @throws InvalidArgumentException Якщо дані мають неправильний формат або відсутні обов'язкові поля
     */
    private function updateFields(Payment $payment, array $data, bool $partial): void
    {
        // 1. Пошук та встановлення пов'язаного бронювання (Booking)
        if (isset($data['bookingId'])) {
            $booking = $this->bookingRepository->find($data['bookingId']);
            if (!$booking) {
                throw new NotFoundHttpException("Бронювання з ID {$data['bookingId']} не знайдено.");
            }
            $payment->setBooking($booking);
        } elseif (!$partial && !$payment->getBooking()) {
            // Для нового платежу (не часткове оновлення) Booking ID є обов'язковим
            throw new InvalidArgumentException("Поле 'bookingId' є обов'язковим.");
        }

        // 2. Встановлення суми (Amount)
        if (isset($data['amount'])) {
            if (!is_numeric($data['amount']) || (float)$data['amount'] <= 0) {
                throw new InvalidArgumentException("Сума 'amount' має бути позитивним числом.");
            }
            $payment->setAmount((float) $data['amount']);
        } elseif (!$partial && $payment->getAmount() === null) {
            throw new InvalidArgumentException("Поле 'amount' є обов'язковим.");
        }

        // 3. Встановлення методу (Method)
        if (isset($data['method'])) {
            $payment->setMethod($data['method']);
        } elseif (!$partial && $payment->getMethod() === null) {
            $payment->setMethod('UNKNOWN'); // Встановлення значення за замовчуванням при створенні
        }

        // 4. Встановлення статусу (Status)
        if (isset($data['status'])) {
            $status = strtoupper($data['status']);
            if (!in_array($status, self::ALLOWED_STATUSES)) {
                throw new InvalidArgumentException("Недійсний статус: {$data['status']}. Дозволені: " . implode(', ', self::ALLOWED_STATUSES));
            }
            $payment->setStatus($status);
        } elseif (!$partial && $payment->getStatus() === null) {
            $payment->setStatus(self::ALLOWED_STATUSES[0]); // PENDING за замовчуванням при створенні
        }

        // 5. Встановлення дати оплати (PaidAt)
        if (isset($data['paidAt'])) {
            try {
                $date = new DateTimeImmutable($data['paidAt']);
                $payment->setPaidAt($date);
            } catch (Exception $e) {
                throw new InvalidArgumentException("Неправильний формат дати оплати 'paidAt'.");
            }
        } elseif (!$partial && $payment->getPaidAt() === null) {
            // Встановлення поточної дати за замовчуванням при створенні, якщо не вказано
            $payment->setPaidAt(new DateTimeImmutable());
        }
    }
}