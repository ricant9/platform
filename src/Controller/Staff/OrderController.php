<?php
// src/Controller/Staff/OrderController.php

namespace App\Controller\Staff;

use App\Entity\Order;
use App\Entity\ActivityLog;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/staff/orders')]
#[IsGranted('ROLE_STAFF')]
class OrderController extends AbstractController
{
    #[Route('/', name: 'staff_order_index', methods: ['GET'])]
public function index(OrderRepository $orderRepository, Request $request): Response
{
    $status = $request->query->get('status');
    $deliveryType = $request->query->get('delivery_type');
    $dateFrom = $request->query->get('date_from');
    $dateTo = $request->query->get('date_to');

    // Build query based on filters
    $criteria = [];
    
    if ($status) {
        $criteria['status'] = $status;
    }
    
    if ($deliveryType) {
        $criteria['deliveryType'] = $deliveryType;
    }

    $orders = $orderRepository->findBy($criteria, ['orderDate' => 'DESC']);

    // Apply date filtering if needed
    if ($dateFrom || $dateTo) {
        $orders = array_filter($orders, function($order) use ($dateFrom, $dateTo) {
            $orderDate = $order->getOrderDate()->format('Y-m-d');
            
            if ($dateFrom && $orderDate < $dateFrom) {
                return false;
            }
            
            if ($dateTo && $orderDate > $dateTo) {
                return false;
            }
            
            return true;
        });
    }

    return $this->render('staff/order/index.html.twig', [
        'orders' => $orders,
        'pendingOrders' => $orderRepository->findBy(['status' => 'pending'], ['orderDate' => 'ASC']),
        'processingOrders' => $orderRepository->findBy(['status' => 'processing'], ['orderDate' => 'ASC']),
        'completedOrders' => $orderRepository->findBy(['status' => 'completed'], ['orderDate' => 'DESC'], 20),
    ]);
}

    #[Route('/{id}/update-status', name: 'staff_order_update_status', methods: ['POST'])]
public function updateStatus(Request $request, Order $order, EntityManagerInterface $entityManager): Response
{
    if ($this->isCsrfTokenValid('update-status'.$order->getId(), $request->request->get('_token'))) {
        $newStatus = $request->request->get('status');
        $oldStatus = $order->getStatus();
        
        // Validate the status
        if (in_array($newStatus, ['pending', 'processing', 'completed', 'cancelled'])) {
            $order->setStatus($newStatus);
            
            // Log activity
            $activityLog = new ActivityLog('update_order', $this->getUser(), $this->getClientIp(), 
                "Changed order {$order->getOrderNumber()} status from {$oldStatus} to {$newStatus}");
            $entityManager->persist($activityLog);
            
            $entityManager->flush();

            $this->addFlash('success', "Order status updated to {$newStatus}.");
        }
    }

    return $this->redirectToRoute('staff_order_index');
}

    #[Route('/pending', name: 'staff_order_pending', methods: ['GET'])]
    public function pendingOrders(OrderRepository $orderRepository): Response
    {
        $orders = $orderRepository->findBy(
            ['status' => 'pending'],
            ['orderDate' => 'ASC']
        );

        return $this->render('staff/order/pending.html.twig', [
            'orders' => $orders,
        ]);
    }

    #[Route('/{id}', name: 'staff_order_show', methods: ['GET'])]
    public function show(Order $order): Response
    {
        return $this->render('staff/order/show.html.twig', [
            'order' => $order,
        ]);
    }

    #[Route('/{id}/accept', name: 'staff_order_accept', methods: ['POST'])]
    public function accept(Request $request, Order $order, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('accept'.$order->getId(), $request->request->get('_token'))) {
            $oldStatus = $order->getStatus();
            $order->setStatus('processing');
            
            // Log activity
            $activityLog = new ActivityLog('update_order', $this->getUser(), $this->getClientIp(), 
                "Accepted order {$order->getOrderNumber()} for processing");
            $entityManager->persist($activityLog);
            
            $entityManager->flush();

            $this->addFlash('success', 'Order accepted for processing.');
        }

        return $this->redirectToRoute('staff_order_show', ['id' => $order->getId()]);
    }

    #[Route('/{id}/complete', name: 'staff_order_complete', methods: ['POST'])]
    public function complete(Request $request, Order $order, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('complete'.$order->getId(), $request->request->get('_token'))) {
            $oldStatus = $order->getStatus();
            $order->setStatus('completed');
            
            // Log activity
            $activityLog = new ActivityLog('update_order', $this->getUser(), $this->getClientIp(), 
                "Completed order {$order->getOrderNumber()}");
            $entityManager->persist($activityLog);
            
            $entityManager->flush();

            $this->addFlash('success', 'Order marked as completed.');
        }

        return $this->redirectToRoute('staff_order_show', ['id' => $order->getId()]);
    }

    #[Route('/{id}/cancel', name: 'staff_order_cancel', methods: ['POST'])]
    public function cancel(Request $request, Order $order, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('cancel'.$order->getId(), $request->request->get('_token'))) {
            $oldStatus = $order->getStatus();
            $order->setStatus('cancelled');
            
            // Log activity
            $activityLog = new ActivityLog('update_order', $this->getUser(), $this->getClientIp(), 
                "Cancelled order {$order->getOrderNumber()}");
            $entityManager->persist($activityLog);
            
            $entityManager->flush();

            $this->addFlash('success', 'Order cancelled.');
        }

        return $this->redirectToRoute('staff_order_show', ['id' => $order->getId()]);
    }

    private function getClientIp(): ?string
    {
        $request = $this->container->get('request_stack')->getCurrentRequest();
        return $request ? $request->getClientIp() : null;
    }
}