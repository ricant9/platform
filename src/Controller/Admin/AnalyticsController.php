<?php
// src/Controller/Admin/AnalyticsController.php

namespace App\Controller\Admin;

use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/analytics')]
#[IsGranted('ROLE_ADMIN')]
class AnalyticsController extends AbstractController
{
    #[Route('/', name: 'admin_analytics_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/analytics/index.html.twig');
    }

    #[Route('/sales-data', name: 'admin_analytics_sales_data', methods: ['GET'])]
    public function salesData(OrderRepository $orderRepository): JsonResponse
    {
        // Get sales data for the last 30 days
        $salesData = $orderRepository->getSalesDataLast30Days();
        
        return $this->json($salesData);
    }

    #[Route('/top-products', name: 'admin_analytics_top_products', methods: ['GET'])]
    public function topProducts(ProductRepository $productRepository): JsonResponse
    {
        // Get top selling products (you'll need to implement this in repository)
        $topProducts = $productRepository->getTopSellingProducts(10);
        
        return $this->json($topProducts);
    }

    #[Route('/user-growth', name: 'admin_analytics_user_growth', methods: ['GET'])]
    public function userGrowth(UserRepository $userRepository): JsonResponse
    {
        // Get user growth data for the last 12 months
        $growthData = $userRepository->getUserGrowthLast12Months();
        
        return $this->json($growthData);
    }

    #[Route('/revenue-stats', name: 'admin_analytics_revenue_stats', methods: ['GET'])]
    public function revenueStats(OrderRepository $orderRepository): JsonResponse
    {
        $stats = [
            'today' => $orderRepository->getTodayRevenue(),
            'this_week' => $orderRepository->getWeeklyRevenue(),
            'this_month' => $orderRepository->getMonthlyRevenue(),
            'this_year' => $orderRepository->getYearlyRevenue(),
        ];
        
        return $this->json($stats);
    }
}