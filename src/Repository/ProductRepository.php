<?php
// src/Repository/ProductRepository.php

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Product>
 */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    public function findLowStockProducts(): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.stock', 's')
            ->where('s.quantity <= s.minimumStockLevel')
            ->andWhere('p.isActive = :active')
            ->setParameter('active', true)
            ->orderBy('s.quantity', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function search(string $query, bool $activeOnly = false): array
    {
        $qb = $this->createQueryBuilder('p')
            ->where('p.name LIKE :query OR p.description LIKE :query')
            ->setParameter('query', '%' . $query . '%');
        
        if ($activeOnly) {
            $qb->andWhere('p.isActive = :active')
                ->setParameter('active', true);
        }
        
        return $qb->orderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findAvailableProducts(): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.isActive = :active')
            ->setParameter('active', true)
            ->orderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByCategory(string $category, bool $activeOnly = true): array
    {
        $qb = $this->createQueryBuilder('p')
            ->where('p.category = :category')
            ->setParameter('category', $category);
        
        if ($activeOnly) {
            $qb->andWhere('p.isActive = :active')
                ->setParameter('active', true);
        }
        
        return $qb->orderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function getTopSellingProducts(int $limit = 10): array
    {
        // Note: This requires an order_items table with product_id
        // You might need to adjust this based on your actual schema
        $connection = $this->getEntityManager()->getConnection();
        
        $sql = "
            SELECT 
                p.id,
                p.name,
                p.price,
                COUNT(oi.id) as total_sold,
                SUM(oi.quantity) as total_quantity
            FROM products p
            LEFT JOIN order_items oi ON p.id = oi.product_id
            LEFT JOIN orders o ON oi.order_id = o.id
            WHERE o.status = 'completed'
            GROUP BY p.id
            ORDER BY total_quantity DESC
            LIMIT :limit
        ";
        
        $stmt = $connection->prepare($sql);
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $result = $stmt->executeQuery();
        
        return $result->fetchAllAssociative();
    }

    public function findProductsWithLowStock(): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.stock', 's')
            ->where('s.quantity <= s.minimumStockLevel')
            ->andWhere('p.isActive = :active')
            ->setParameter('active', true)
            ->orderBy('s.quantity', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findProductsOutOfStock(): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.stock', 's')
            ->where('s.quantity = 0 OR s.quantity IS NULL')
            ->andWhere('p.isActive = :active')
            ->setParameter('active', true)
            ->orderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    // Add these to your existing ProductRepository.php
public function getProductsWithStockInfo(): array
{
    return $this->createQueryBuilder('p')
        ->leftJoin('p.stock', 's')
        ->select('p', 's')
        ->orderBy('p.name', 'ASC')
        ->getQuery()
        ->getResult();
}

public function findActiveProductsByCategory(string $category = null): array
{
    $qb = $this->createQueryBuilder('p')
        ->where('p.isActive = :active')
        ->setParameter('active', true);

    if ($category) {
        $qb->andWhere('p.category = :category')
            ->setParameter('category', $category);
    }

    return $qb->orderBy('p.name', 'ASC')
        ->getQuery()
        ->getResult();
}
}