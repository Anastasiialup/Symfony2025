<?php

namespace App\Repository;

use App\Entity\Booking;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * @extends ServiceEntityRepository<Booking>
 */
class BookingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Booking::class);
    }

    /**
     * Повертає пагінований та відфільтрований список бронювань.
     *
     * @param array<string, mixed> $filters Параметри фільтрації (studentId, roomId, status).
     * @param int $limit Максимальна кількість елементів на сторінці.
     * @param int $page Номер сторінки (починаючи з 1).
     * @return array<string, mixed> Масив, що містить елементи ('items'), загальну кількість сторінок ('totalPageCount') та загальну кількість елементів ('totalItems').
     */
    public function findPaginatedAndFiltered(array $filters, int $limit, int $page): array
    {
        // 1. Створення QueryBuilder з JOIN для фільтрації за пов'язаними сутностями
        $qb = $this->createQueryBuilder('b')
            ->leftJoin('b.student', 's')
            ->leftJoin('b.room', 'r')
            ->select('b');

        // 2. Застосування фільтрів

        // Фільтрація за ID студента (пов'язана сутність)
        if (isset($filters['studentId'])) {
            $qb->andWhere('s.id = :studentId')
                ->setParameter('studentId', $filters['studentId']);
        }

        // Фільтрація за ID кімнати (пов'язана сутність)
        if (isset($filters['roomId'])) {
            $qb->andWhere('r.id = :roomId')
                ->setParameter('roomId', $filters['roomId']);
        }

        // Фільтрація за статусом (поле в Booking)
        if (isset($filters['status'])) {
            $qb->andWhere('b.status = :status')
                ->setParameter('status', $filters['status']);
        }

        // 3. Сортування
        $qb->orderBy('b.id', 'ASC');

        // 4. Пагінація
        $paginator = new Paginator($qb->getQuery());
        $totalItems = count($paginator);
        $pagesCount = $limit > 0 ? ceil($totalItems / $limit) : 0;

        $paginator
            ->getQuery()
            ->setFirstResult($limit * ($page - 1))
            ->setMaxResults($limit);

        return [
            'items' => $paginator->getQuery()->getResult(),
            'totalPageCount' => $pagesCount,
            'totalItems' => $totalItems
        ];
    }
}