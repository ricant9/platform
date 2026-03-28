<?php
// src/Repository/OrderRepository.php

namespace App\Repository;

use App\Entity\Order;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Order>
 */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    public function countTodayOrders(): int
    {
        $today = new \DateTime('today');
        $tomorrow = new \DateTime('tomorrow');

        return $this->createQueryBuilder('o')
            ->select('COUNT(o.id)')
            ->where('o.orderDate >= :today')
            ->andWhere('o.orderDate < :tomorrow')
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function getTodayRevenue(): float
    {
        $today = new \DateTime('today');
        $tomorrow = new \DateTime('tomorrow');

        $result = $this->createQueryBuilder('o')
            ->select('SUM(o.totalPrice)')
            ->where('o.orderDate >= :today')
            ->andWhere('o.orderDate < :tomorrow')
            ->andWhere('o.status = :completed')
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->setParameter('completed', 'completed')
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    public function getWeeklyRevenue(): float
    {
        $startOfWeek = new \DateTime('monday this week');
        $startOfWeek->setTime(0, 0, 0);
        
        $startOfNextWeek = new \DateTime('monday next week');
        $startOfNextWeek->setTime(0, 0, 0);

        $result = $this->createQueryBuilder('o')
            ->select('SUM(o.totalPrice)')
            ->where('o.orderDate >= :start')
            ->andWhere('o.orderDate < :end')
            ->andWhere('o.status = :completed')
            ->setParameter('start', $startOfWeek)
            ->setParameter('end', $startOfNextWeek)
            ->setParameter('completed', 'completed')
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    public function getMonthlyRevenue(): float
    {
        $startOfMonth = new \DateTime('first day of this month');
        $startOfMonth->setTime(0, 0, 0);
        
        $startOfNextMonth = new \DateTime('first day of next month');
        $startOfNextMonth->setTime(0, 0, 0);

        $result = $this->createQueryBuilder('o')
            ->select('SUM(o.totalPrice)')
            ->where('o.orderDate >= :start')
            ->andWhere('o.orderDate < :end')
            ->andWhere('o.status = :completed')
            ->setParameter('start', $startOfMonth)
            ->setParameter('end', $startOfNextMonth)
            ->setParameter('completed', 'completed')
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    public function getYearlyRevenue(): float
    {
        $startOfYear = new \DateTime('first day of January this year');
        $startOfYear->setTime(0, 0, 0);
        
        $startOfNextYear = new \DateTime('first day of January next year');
        $startOfNextYear->setTime(0, 0, 0);

        $result = $this->createQueryBuilder('o')
            ->select('SUM(o.totalPrice)')
            ->where('o.orderDate >= :start')
            ->andWhere('o.orderDate < :end')
            ->andWhere('o.status = :completed')
            ->setParameter('start', $startOfYear)
            ->setParameter('end', $startOfNextYear)
            ->setParameter('completed', 'completed')
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    public function getSalesDataLast30Days(): array
    {
        $startDate = new \DateTime('-30 days');
        $startDate->setTime(0, 0, 0);
        
        $endDate = new \DateTime('tomorrow');
        $endDate->setTime(0, 0, 0);

        $connection = $this->getEntityManager()->getConnection();
        
        $sql = "
            SELECT 
                DATE(o.order_date) as date,
                COUNT(o.id) as order_count,
                SUM(o.total_price) as revenue
            FROM orders o
            WHERE o.order_date >= :start_date 
                AND o.order_date < :end_date
                AND o.status = 'completed'
            GROUP BY DATE(o.order_date)
            ORDER BY date
        ";
        
        $stmt = $connection->prepare($sql);
        $stmt->bindValue('start_date', $startDate->format('Y-m-d'));
        $stmt->bindValue('end_date', $endDate->format('Y-m-d'));
        $result = $stmt->executeQuery();
        
        return $result->fetchAllAssociative();
    }

    public function findOrdersByStatus(string $status, int $limit = null): array
    {
        $qb = $this->createQueryBuilder('o')
            ->where('o.status = :status')
            ->setParameter('status', $status)
            ->orderBy('o.orderDate', 'DESC');
        
        if ($limit) {
            $qb->setMaxResults($limit);
        }
        
        return $qb->getQuery()->getResult();
    }

    public function findRecentOrders(int $limit = 10): array
    {
        return $this->createQueryBuilder('o')
            ->orderBy('o.orderDate', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findOrdersByUser($userId, int $limit = null): array
    {
        $qb = $this->createQueryBuilder('o')
            ->where('o.user = :userId')
            ->setParameter('userId', $userId)
            ->orderBy('o.orderDate', 'DESC');
        
        if ($limit) {
            $qb->setMaxResults($limit);
        }
        
        return $qb->getQuery()->getResult();
    }
    // Add these to your existing OrderRepository.php
public function getOrderStatsByDateRange(\DateTime $start, \DateTime $end): array
{
    return $this->createQueryBuilder('o')
        ->select('COUNT(o.id) as total_orders', 'SUM(o.totalPrice) as total_revenue')
        ->where('o.orderDate >= :start')
        ->andWhere('o.orderDate <= :end')
        ->andWhere('o.status = :completed')
        ->setParameter('start', $start)
        ->setParameter('end', $end)
        ->setParameter('completed', 'completed')
        ->getQuery()
        ->getSingleResult();
}

    public function getOrdersByStatusCount(): array
    {
        $connection = $this->getEntityManager()->getConnection();
        
        $sql = "
            SELECT 
                status,
                COUNT(*) as count
            FROM orders
            GROUP BY status
            ORDER BY count DESC
        ";
        
        $stmt = $connection->prepare($sql);
        $result = $stmt->executeQuery();
        
        return $result->fetchAllAssociative();
    }
}