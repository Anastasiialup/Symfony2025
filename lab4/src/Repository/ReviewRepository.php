<?php

namespace App\Repository;

use App\Entity\Review;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;

/**
 * @extends ServiceEntityRepository<Review>
 */
class ReviewRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Review::class);
    }

    /**
     * Формує QueryBuilder з фільтрами.
     *
     * @param array $criteria Фільтри: ['dormitory' => int|null, 'student' => int|null, 'rating' => int|null]
     * @param string $alias Аліас для QueryBuilder
     * @return QueryBuilder
     */
    private function createFilteredQueryBuilder(array $criteria, string $alias = 'r'): QueryBuilder
    {
        $qb = $this->createQueryBuilder($alias)
            ->orderBy($alias . '.createdAt', 'DESC'); // Сортуємо за датою створення

        if (!empty($criteria['dormitoryId'])) {
            $qb->andWhere($alias . '.dormitory = :dormitoryId')
                ->setParameter('dormitoryId', $criteria['dormitoryId']);
        }

        if (!empty($criteria['studentId'])) {
            $qb->andWhere($alias . '.student = :studentId')
                ->setParameter('studentId', $criteria['studentId']);
        }

        if (!empty($criteria['rating'])) {
            $qb->andWhere($alias . '.rating = :rating')
                ->setParameter('rating', $criteria['rating']);
        }

        return $qb;
    }

    /**
     * Знаходить відгуки з пагінацією та фільтрацією.
     *
     * @param array $criteria Фільтри
     * @param int $limit Обмеження кількості результатів
     * @param int $offset Зсув
     * @return Review[]
     */
    public function findByCriteria(array $criteria, int $limit, int $offset): array
    {
        return $this->createFilteredQueryBuilder($criteria)
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    /**
     * Підраховує загальну кількість відгуків за критеріями.
     *
     * @param array $criteria Фільтри
     * @return int
     */
    public function countByCriteria(array $criteria): int
    {
        return $this->createFilteredQueryBuilder($criteria, 'r')
            ->select('COUNT(r.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }
}