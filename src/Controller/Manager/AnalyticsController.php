<?php
// src/Controller/Manager/AnalyticsController.php

namespace App\Controller\Manager;

use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/manager/analytics')]
#[IsGranted('ROLE_MANAGER')]
class AnalyticsController extends AbstractController
{
    #[Route('/', name: 'manager_analytics_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('manager/analytics/index.html.twig');
    }

    #[Route('/sales-data', name: 'manager_analytics_sales_data', methods: ['GET'])]
    public function salesData(OrderRepository $orderRepository): JsonResponse
    {
        // Get sales data for the last 30 days
        $salesData = $orderRepository->getSalesDataLast30Days();
        
        return $this->json($salesData);
    }

    #[Route('/top-products', name: 'manager_analytics_top_products', methods: ['GET'])]
    public function topProducts(ProductRepository $productRepository): JsonResponse
    {
        // Get top selling products
        $topProducts = $productRepository->getTopSellingProducts(10);
        
        return $this->json($topProducts);
    }

    #[Route('/revenue-stats', name: 'manager_analytics_revenue_stats', methods: ['GET'])]
    public function revenueStats(OrderRepository $orderRepository): JsonResponse
    {
        $stats = [
            'today' => $orderRepository->getTodayRevenue(),
            'this_week' => $orderRepository->getWeeklyRevenue(),
            'this_month' => $orderRepository->getMonthlyRevenue(),
        ];
        
        return $this->json($stats);
    }
}