<?php

namespace App\Repository;

use App\Entity\Facility;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Facility>
 */
class FacilityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Facility::class);
    }

    /**
     * Отримує пагінований та відфільтрований список зручностей.
     *
     * @param array<string, mixed> $filters Параметри фільтрації ('name').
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

        // 1. Створення QueryBuilder для отримання даних
        $qb = $this->createQueryBuilder('f')
            ->orderBy('f.name', 'ASC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        // 2. Застосування фільтрів
        if (!empty($filters['name'])) {
            // Фільтрація за назвою (пошук за частиною слова)
            $qb->andWhere('f.name LIKE :name')
                ->setParameter('name', '%' . $filters['name'] . '%');
        }

        // 3. Виконання запиту для отримання елементів
        $results = $qb->getQuery()->getResult();


        // 4. Отримання загальної кількості елементів (без пагінації)
        $qbCount = $this->createQueryBuilder('f_count')
            ->select('COUNT(f_count.id)');

        // Застосовуємо ті ж самі фільтри
        if (!empty($filters['name'])) {
            $qbCount->andWhere('f_count.name LIKE :name_count')
                ->setParameter('name_count', '%' . $filters['name'] . '%');
        }

        $totalItems = (int) $qbCount->getQuery()->getSingleScalarResult();
        $totalPages = (int) ceil($totalItems / $limit);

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