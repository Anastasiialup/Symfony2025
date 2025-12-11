<?php

namespace App\Repository;

use App\Entity\BookingFacility;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * @extends ServiceEntityRepository<BookingFacility>
 *
 * @method BookingFacility|null find($id, $lockMode = null, $lockVersion = null)
 * @method BookingFacility|null findOneBy(array $criteria, array $orderBy = null)
 * @method BookingFacility[]    findAll()
 * @method BookingFacility[]    findBy(array $criteria, array $orderBy = null)
 */
class BookingFacilityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BookingFacility::class);
    }

    /**
     * Отримує пагінований та відфільтрований список BookingFacility.
     *
     * @param array<string, mixed> $filters Параметри фільтрації (наприклад, 'bookingId', 'facilityId', 'minQuantity').
     * @param int $limit Максимальна кількість елементів на сторінці.
     * @param int $page Номер сторінки.
     * @return array<string, mixed> Масив, що містить 'items', 'totalPageCount', 'totalItems'.
     */
    public function findPaginatedAndFiltered(array $filters, int $limit, int $page): array
    {
        $offset = ($page - 1) * $limit;

        $qb = $this->createQueryBuilder('bf')
            ->select('bf', 'b', 'f') // Вибираємо BookingFacility, Booking та Facility
            ->leftJoin('bf.booking', 'b') // Приєднання до Booking
            ->leftJoin('bf.facility', 'f'); // Приєднання до Facility

        // --- Застосування фільтрів ---

        // Фільтр за ID бронювання
        if (!empty($filters['bookingId'])) {
            $qb->andWhere('b.id = :bookingId')
                ->setParameter('bookingId', $filters['bookingId']);
        }

        // Фільтр за ID послуги/об'єкта
        if (!empty($filters['facilityId'])) {
            $qb->andWhere('f.id = :facilityId')
                ->setParameter('facilityId', $filters['facilityId']);
        }

        // Фільтр за мінімальною кількістю
        if (!empty($filters['minQuantity'])) {
            $qb->andWhere('bf.quantity >= :minQuantity')
                ->setParameter('minQuantity', (int) $filters['minQuantity']);
        }

        // Фільтр за максимальною ціною на момент бронювання
        if (!empty($filters['maxPrice'])) {
            // Використовуємо CAST, оскільки priceAtBooking - це string
            $qb->andWhere('CAST(bf.priceAtBooking AS NUMERIC(10, 2)) <= :maxPrice')
                ->setParameter('maxPrice', (float) $filters['maxPrice']);
        }

        // --- Пагінація ---
        $qb->orderBy('bf.id', 'ASC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        // --- Виконання запиту та пагінація ---
        $paginator = new Paginator($qb->getQuery(), true);
        $totalItems = count($paginator);
        $totalPageCount = $limit > 0 ? (int) ceil($totalItems / $limit) : 0;

        return [
            'items' => iterator_to_array($paginator->getIterator()),
            'totalPageCount' => $totalPageCount,
            'totalItems' => $totalItems,
            'currentPage' => $page,
            'limit' => $limit,
        ];
    }
}