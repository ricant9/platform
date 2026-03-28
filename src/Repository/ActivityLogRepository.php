<?php
// src/Repository/ActivityLogRepository.php

namespace App\Repository;

use App\Entity\ActivityLog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ActivityLog>
 */
class ActivityLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ActivityLog::class);
    }

    public function findRecentActivities(int $limit = 50): array
    {
        return $this->createQueryBuilder('a')
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findPaginated(int $page = 1, int $limit = 50): array
    {
        $offset = ($page - 1) * $limit;

        return $this->createQueryBuilder('a')
            ->orderBy('a.createdAt', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findWithFilters(array $filters, int $page = 1, int $limit = 50): array
    {
        $offset = ($page - 1) * $limit;
        $qb = $this->createQueryBuilder('a');

        if (!empty($filters['user'])) {
            $qb->andWhere('a.username LIKE :user OR a.userId = :userId')
                ->setParameter('user', '%' . $filters['user'] . '%')
                ->setParameter('userId', (int) $filters['user']);
        }

        if (!empty($filters['action'])) {
            $qb->andWhere('a.action = :action')
                ->setParameter('action', $filters['action']);
        }

        if (!empty($filters['date_from'])) {
            $dateFrom = new \DateTime($filters['date_from']);
            $qb->andWhere('a.createdAt >= :date_from')
                ->setParameter('date_from', $dateFrom);
        }

        if (!empty($filters['date_to'])) {
            $dateTo = new \DateTime($filters['date_to']);
            $dateTo->setTime(23, 59, 59);
            $qb->andWhere('a.createdAt <= :date_to')
                ->setParameter('date_to', $dateTo);
        }

        return $qb->orderBy('a.createdAt', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function deleteOldLogs(int $days = 90): int
    {
        $date = new \DateTime();
        $date->modify("-$days days");

        $qb = $this->createQueryBuilder('a')
            ->delete()
            ->where('a.createdAt < :date')
            ->setParameter('date', $date);

        return $qb->getQuery()->execute();
    }

    public function countByAction(string $action): int
    {
        return $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.action = :action')
            ->setParameter('action', $action)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function getUserActivities($userId, int $limit = 20): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.userId = :userId')
            ->setParameter('userId', $userId)
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}