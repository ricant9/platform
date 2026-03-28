<?php
// src/Repository/StockRepository.php

namespace App\Repository;

use App\Entity\Stock;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Stock>
 */
class StockRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Stock::class);
    }

    public function findLowStock(): array
    {
        return $this->createQueryBuilder('s')
            ->join('s.product', 'p')
            ->where('s.quantity <= s.minimumStockLevel')
            ->andWhere('p.isActive = :active')
            ->setParameter('active', true)
            ->orderBy('s.quantity', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOutOfStock(): array
    {
        return $this->createQueryBuilder('s')
            ->join('s.product', 'p')
            ->where('s.quantity = 0')
            ->andWhere('p.isActive = :active')
            ->setParameter('active', true)
            ->orderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findAllWithProducts(): array
    {
        return $this->createQueryBuilder('s')
            ->join('s.product', 'p')
            ->orderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findStockByProduct($productId): ?Stock
    {
        return $this->createQueryBuilder('s')
            ->join('s.product', 'p')
            ->where('p.id = :productId')
            ->setParameter('productId', $productId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function getStockValue(): float
    {
        $result = $this->createQueryBuilder('s')
            ->select('SUM(s.quantity * p.price)')
            ->join('s.product', 'p')
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    public function findProductsNeedRestocking(int $threshold = 5): array
    {
        return $this->createQueryBuilder('s')
            ->join('s.product', 'p')
            ->where('s.quantity <= :threshold')
            ->andWhere('p.isActive = :active')
            ->setParameter('threshold', $threshold)
            ->setParameter('active', true)
            ->orderBy('s.quantity', 'ASC')
            ->getQuery()
            ->getResult();
    }
}