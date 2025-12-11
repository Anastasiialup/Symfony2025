<?php

namespace App\Repository;

use App\Entity\Room;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Room>
 */
class RoomRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Room::class);
    }

    /**
     * Знаходить кімнати за заданими критеріями з пагінацією.
     *
     * @param array $criteria Критерії фільтрації
     * @param int $limit Обмеження результатів
     * @param int $offset Зміщення
     * @return Room[]
     */
    public function findByCriteria(array $criteria, int $limit, int $offset): array
    {
        $qb = $this->createQueryBuilder('r')
            ->orderBy('r.id', 'ASC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        $this->applyFilters($qb, $criteria);

        return $qb->getQuery()->getResult();
    }

    /**
     * Підраховує загальну кількість кімнат за заданими критеріями.
     *
     * @param array $criteria Критерії фільтрації
     * @return int
     */
    public function countByCriteria(array $criteria): int
    {
        $qb = $this->createQueryBuilder('r')
            ->select('COUNT(r.id)');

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
            // Приєднуємо Dormitory, якщо потрібно, але краще використовувати direct link:
            // Припускаємо, що зв'язок називається 'dormitory'
            $qb->andWhere('r.dormitory = :dormitoryId')
                ->setParameter('dormitoryId', $criteria['dormitoryId']);
        }

        // Фільтр за місткістю
        if (!empty($criteria['capacity'])) {
            $qb->andWhere('r.capacity = :capacity')
                ->setParameter('capacity', $criteria['capacity']);
        }

        // Фільтр за статусом (який у сутності називається status)
        if (!empty($criteria['status'])) {
            $qb->andWhere('r.status = :status')
                ->setParameter('status', $criteria['status']);
        }
    }
}