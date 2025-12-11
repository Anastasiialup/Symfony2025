<?php

namespace App\Repository;

use App\Entity\Staff;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Staff>
 */
class StaffRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Staff::class);
    }

    /**
     * Знаходить співробітників за заданими критеріями з пагінацією.
     *
     * @param array $criteria Критерії фільтрації
     * @param int $limit Обмеження результатів
     * @param int $offset Зміщення
     * @return Staff[]
     */
    public function findByCriteria(array $criteria, int $limit, int $offset): array
    {
        $qb = $this->createQueryBuilder('s')
            ->orderBy('s.lastName', 'ASC') // Сортуємо за прізвищем
            ->addOrderBy('s.firstName', 'ASC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        $this->applyFilters($qb, $criteria);

        return $qb->getQuery()->getResult();
    }

    /**
     * Підраховує загальну кількість співробітників за заданими критеріями.
     *
     * @param array $criteria Критерії фільтрації
     * @return int
     */
    public function countByCriteria(array $criteria): int
    {
        $qb = $this->createQueryBuilder('s')
            ->select('COUNT(s.id)');

        $this->applyFilters($qb, $criteria);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * Застосовує фільтри до QueryBuilder.
     */
    private function applyFilters(\Doctrine\ORM\QueryBuilder $qb, array $criteria): void
    {
        // Фільтр за ID гуртожитку
        if (!empty($criteria['dormitoryId'])) {
            $qb->andWhere('s.dormitory = :dormitoryId')
                ->setParameter('dormitoryId', $criteria['dormitoryId']);
        }

        // Фільтр за роллю
        if (!empty($criteria['role'])) {
            $qb->andWhere('s.role = :role')
                ->setParameter('role', $criteria['role']);
        }

        // Фільтр за прізвищем (використовуємо LIKE для часткового збігу)
        if (!empty($criteria['lastName'])) {
            $qb->andWhere('s.lastName LIKE :lastName')
                ->setParameter('lastName', '%' . $criteria['lastName'] . '%');
        }
    }
}