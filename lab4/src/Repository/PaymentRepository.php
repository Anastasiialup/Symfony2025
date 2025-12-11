<?php

namespace App\Repository;

use App\Entity\Payment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;

/**
 * @extends ServiceEntityRepository<Payment>
 */
class PaymentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Payment::class);
    }

    /**
     * Створює базовий QueryBuilder з фільтрацією за критеріями.
     */
    private function createFilteredQueryBuilder(array $criteria): QueryBuilder
    {
        $qb = $this->createQueryBuilder('p');

        foreach ($criteria as $field => $value) {
            // Фільтр за ID бронювання
            if ($field === 'booking') {
                $qb->andWhere('p.booking = :bookingId')
                    ->setParameter('bookingId', $value);
                // Фільтр за статусом
            } elseif ($field === 'status') {
                $qb->andWhere('p.status = :status')
                    ->setParameter('status', $value);
            }
            // Додайте інші фільтри тут за потреби
        }

        return $qb;
    }

    /**
     * Отримує платежі за критеріями, з лімітом та зміщенням.
     */
    public function findByCriteria(array $criteria, int $limit, int $offset): array
    {
        return $this->createFilteredQueryBuilder($criteria)
            ->orderBy('p.paidAt', 'DESC') // Сортування за датою оплати
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    /**
     * Підраховує загальну кількість платежів за критеріями.
     */
    public function countByCriteria(array $criteria): int
    {
        $count = $this->createFilteredQueryBuilder($criteria)
            ->select('COUNT(p.id)')
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $count;
    }
}