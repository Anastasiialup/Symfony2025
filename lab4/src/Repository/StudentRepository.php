<?php

namespace App\Repository;

use App\Entity\Student;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;

/**
 * @extends ServiceEntityRepository<Student>
 */
class StudentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Student::class);
    }

    /**
     * Знаходить студентів за заданими критеріями з пагінацією.
     *
     * @param array $criteria Критерії фільтрації
     * @param int $limit Обмеження результатів
     * @param int $offset Зміщення
     * @return Student[]
     */
    public function findByCriteria(array $criteria, int $limit, int $offset): array
    {
        $qb = $this->createQueryBuilder('s')
            ->orderBy('s.lastName', 'ASC')
            ->addOrderBy('s.firstName', 'ASC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        $this->applyFilters($qb, $criteria);

        return $qb->getQuery()->getResult();
    }

    /**
     * Підраховує загальну кількість студентів за заданими критеріями.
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
    private function applyFilters(QueryBuilder $qb, array $criteria): void
    {
        // Фільтр за ID кімнати (room)
        if (!empty($criteria['room'])) {
            $qb->andWhere('s.room = :roomId')
                ->setParameter('roomId', $criteria['room']);
        }

        // Фільтр за прізвищем (lastName, використовуємо LIKE)
        if (!empty($criteria['lastName'])) {
            $qb->andWhere('s.lastName LIKE :lastName')
                ->setParameter('lastName', '%' . $criteria['lastName'] . '%');
        }

        // Фільтр за навчальною групою (group)
        if (!empty($criteria['group'])) {
            // Припускаємо, що у сутності Student є поле 'studentGroup' або 'group'
            $qb->andWhere('s.studentGroup = :studentGroup')
                ->setParameter('studentGroup', $criteria['group']);
        }
    }
}