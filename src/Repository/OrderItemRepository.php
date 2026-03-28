<?php
// src/Repository/OrderItemRepository.php

namespace App\Repository;

use App\Entity\OrderItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OrderItem>
 */
class OrderItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OrderItem::class);
    }

    public function findTopSellingProducts(int $limit = 10): array
    {
        return $this->createQueryBuilder('oi')
            ->select('p.id, p.name, COUNT(oi.id) as order_count, SUM(oi.quantity) as total_quantity')
            ->join('oi.product', 'p')
            ->join('oi.order', 'o')
            ->where('o.status = :completed')
            ->setParameter('completed', 'completed')
            ->groupBy('p.id')
            ->orderBy('total_quantity', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findItemsByOrder($orderId): array
    {
        return $this->createQueryBuilder('oi')
            ->join('oi.order', 'o')
            ->join('oi.product', 'p')
            ->where('o.id = :orderId')
            ->setParameter('orderId', $orderId)
            ->orderBy('oi.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function getDailySalesByProduct(\DateTime $date): array
    {
        $startDate = clone $date;
        $startDate->setTime(0, 0, 0);
        
        $endDate = clone $date;
        $endDate->setTime(23, 59, 59);

        return $this->createQueryBuilder('oi')
            ->select('p.name, SUM(oi.quantity) as quantity, SUM(oi.totalPrice) as revenue')
            ->join('oi.product', 'p')
            ->join('oi.order', 'o')
            ->where('o.orderDate >= :start')
            ->andWhere('o.orderDate <= :end')
            ->andWhere('o.status = :completed')
            ->setParameter('start', $startDate)
            ->setParameter('end', $endDate)
            ->setParameter('completed', 'completed')
            ->groupBy('p.id')
            ->orderBy('quantity', 'DESC')
            ->getQuery()
            ->getResult();
    }
}