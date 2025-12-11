<?php

namespace App\Repository;

use App\Entity\MaintenanceRequest;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<MaintenanceRequest>
 */
class MaintenanceRequestRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MaintenanceRequest::class);
    }

    /**
     * Отримує пагінований та відфільтрований список запитів на обслуговування.
     *
     * @param array<string, mixed> $filters Параметри фільтрації ('status', 'room_id').
     * @param int $limit Максимальна кількість елементів на сторінці.
     * @param int $page Номер сторінки (починається з 1).
     * @return array<string, mixed> Результат з елементами та мета-даними пагінації.
     */
    public function findPaginatedAndFiltered(array $filters, int $limit, int $page): array
    {
        if ($page < 1) {
            $page = 1;
        }
        if ($limit < 1) {
            $limit = 10;
        }

        $offset = ($page - 1) * $limit;

        // 1. QueryBuilder для отримання даних
        $qb = $this->createQueryBuilder('m')
            ->orderBy('m.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        // 2. Застосування фільтрів

        // Фільтрація за статусом ('pending', 'in_progress', 'resolved')
        if (!empty($filters['status'])) {
            $qb->andWhere('m.status = :status')
                ->setParameter('status', $filters['status']);
        }

        // Фільтрація за ID кімнати
        if (!empty($filters['room_id'])) {
            // Припускаємо, що 'room' - це назва поля-зв'язку у MaintenanceRequest
            $qb->andWhere('m.room = :room_id')
                ->setParameter('room_id', $filters['room_id']);
        }

        // 3. Виконання запиту для отримання елементів
        $results = $qb->getQuery()->getResult();


        // 4. Отримання загальної кількості елементів (для пагінації)
        $qbCount = $this->createQueryBuilder('m_count')
            ->select('COUNT(m_count.id)');

        // Застосовуємо ті ж самі фільтри
        if (!empty($filters['status'])) {
            $qbCount->andWhere('m_count.status = :status_count')
                ->setParameter('status_count', $filters['status']);
        }
        if (!empty($filters['room_id'])) {
            $qbCount->andWhere('m_count.room = :room_id_count')
                ->setParameter('room_id_count', $filters['room_id']);
        }

        $totalItems = (int) $qbCount->getQuery()->getSingleScalarResult();
        $totalPages = ($limit > 0) ? (int) ceil($totalItems / $limit) : 0;

        // 5. Повернення результату та мета-даних
        return [
            'items' => $results,
            'pagination' => [
                'totalItems' => $totalItems,
                'limit' => $limit,
                'currentPage' => $page,
                'totalPages' => $totalPages,
                'hasNextPage' => $page < $totalPages,
                'hasPreviousPage' => $page > 1,
            ],
        ];
    }
}