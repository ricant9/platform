<?php
// src/Controller/DashboardController.php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\Product;
use App\Entity\User;
use App\Entity\ActivityLog;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // Log dashboard view activity
        $activityLog = new ActivityLog('view_dashboard', $user, $this->getClientIp());
        $entityManager->persist($activityLog);
        $entityManager->flush();

        // Redirect based on role
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('admin_dashboard');
        }
        
        if ($this->isGranted('ROLE_MANAGER')) {
            return $this->redirectToRoute('manager_dashboard');
        }
        
        if ($this->isGranted('ROLE_STAFF')) {
            return $this->redirectToRoute('staff_dashboard');
        }
        
        // Regular user
        return $this->redirectToRoute('user_dashboard');
    }

    #[Route('/admin/dashboard', name: 'admin_dashboard')]
    #[IsGranted('ROLE_ADMIN')]
    public function adminDashboard(
        EntityManagerInterface $entityManager,
        OrderRepository $orderRepository,
        ProductRepository $productRepository,
        UserRepository $userRepository
    ): Response {
        // Dashboard statistics
        $stats = [
            'total_users' => $userRepository->count([]),
            'total_products' => $productRepository->count([]),
            'total_orders' => $orderRepository->count([]),
            'pending_orders' => $orderRepository->count(['status' => 'pending']),
            'today_orders' => $orderRepository->countTodayOrders(),
            'revenue_today' => $orderRepository->getTodayRevenue(),
            'revenue_month' => $orderRepository->getMonthlyRevenue(),
        ];

        // Recent data
        $recentOrders = $orderRepository->findBy([], ['orderDate' => 'DESC'], 10);
        $recentUsers = $userRepository->findBy([], ['createdAt' => 'DESC'], 10);
        $lowStockProducts = $productRepository->findLowStockProducts();

        // Activity logs
        $activityLogs = $entityManager->getRepository(ActivityLog::class)
            ->findRecentActivities(20);

        return $this->render('dashboard/admin.html.twig', [
            'stats' => $stats,
            'recentOrders' => $recentOrders,
            'recentUsers' => $recentUsers,
            'lowStockProducts' => $lowStockProducts,
            'activityLogs' => $activityLogs,
        ]);
    }

    #[Route('/manager/dashboard', name: 'manager_dashboard')]
    #[IsGranted('ROLE_MANAGER')]
    public function managerDashboard(
        OrderRepository $orderRepository,
        ProductRepository $productRepository,
        UserRepository $userRepository
    ): Response {
        // Manager dashboard statistics
        $stats = [
            'total_products' => $productRepository->count([]),
            'total_orders' => $orderRepository->count([]),
            'pending_orders' => $orderRepository->count(['status' => 'pending']),
            'today_orders' => $orderRepository->countTodayOrders(),
            'revenue_today' => $orderRepository->getTodayRevenue(),
            'revenue_month' => $orderRepository->getMonthlyRevenue(),
        ];

        // Recent data
        $recentOrders = $orderRepository->findBy([], ['orderDate' => 'DESC'], 10);
        $lowStockProducts = $productRepository->findLowStockProducts();

        return $this->render('dashboard/manager.html.twig', [
            'stats' => $stats,
            'recentOrders' => $recentOrders,
            'lowStockProducts' => $lowStockProducts,
        ]);
    }

    #[Route('/staff/dashboard', name: 'staff_dashboard')]
    #[IsGranted('ROLE_STAFF')]
    public function staffDashboard(OrderRepository $orderRepository): Response
    {
        // Staff dashboard - focused on orders
        $pendingOrders = $orderRepository->findBy(
            ['status' => 'pending'],
            ['orderDate' => 'ASC'],
            20
        );

        $processingOrders = $orderRepository->findBy(
            ['status' => 'processing'],
            ['orderDate' => 'ASC'],
            10
        );

        // Add recent orders (last 10 orders of any status for staff view)
        $recentOrders = $orderRepository->findRecentOrders(10);

        return $this->render('dashboard/staff.html.twig', [
            'pendingOrders' => $pendingOrders,
            'processingOrders' => $processingOrders,
            'recentOrders' => $recentOrders, // Add this line
        ]);
    }

    #[Route('/user/dashboard', name: 'user_dashboard')]
    #[IsGranted('ROLE_USER')]
    public function userDashboard(OrderRepository $orderRepository): Response
    {
        $user = $this->getUser();
        
        // User dashboard - personal orders
        $recentOrders = $orderRepository->findBy(
            ['user' => $user],
            ['orderDate' => 'DESC'],
            10
        );

        $pendingOrders = $orderRepository->findBy(
            ['user' => $user, 'status' => 'pending'],
            ['orderDate' => 'DESC']
        );

        return $this->render('dashboard/user.html.twig', [
            'user' => $user,
            'recentOrders' => $recentOrders,
            'pendingOrders' => $pendingOrders,
        ]);
    }

    /**
     * Get client IP address
     */
    private function getClientIp(): ?string
    {
        $request = $this->container->get('request_stack')->getCurrentRequest();
        return $request ? $request->getClientIp() : null;
    }
}