<?php
// src/Controller/Admin/OrderController.php

namespace App\Controller\Admin;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\ActivityLog;
use App\Form\OrderType;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/orders')]
#[IsGranted('ROLE_ADMIN')]
class OrderController extends AbstractController
{
    #[Route('/', name: 'admin_order_index', methods: ['GET'])]
    public function index(OrderRepository $orderRepository): Response
    {
        return $this->render('admin/order/index.html.twig', [
            'orders' => $orderRepository->findBy([], ['orderDate' => 'DESC']),
        ]);
    }

    // In OrderController.php, update the new() method:
    #[Route('/new', name: 'admin_order_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, ProductRepository $productRepository): Response
    {
        $order = new Order();
        
        // Create form with all fields shown for manager
        $form = $this->createForm(OrderType::class, $order, [
            'show_user_field' => true,
            'show_products_field' => true,
            'show_status_field' => true,
        ]);
        
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Set default values for manager-created orders
            $order->setOrderDate(new \DateTime());
            
            // Only set order number if not already set
            if (!$order->getOrderNumber()) {
                $order->setOrderNumber('ORD-' . strtoupper(uniqid()));
            }
            
            // Calculate totals if not already calculated
            if ($order->getItems()->count() > 0 && $order->getTotalPrice() === '0.00') {
                $order->updateOrderTotals(); // Make sure this method exists in your Order entity
            }
            
            $entityManager->persist($order);
            
            // Log activity
            $activityLog = new ActivityLog('create_order', $this->getUser(), $this->getClientIp(), 
                "Created new order: {$order->getOrderNumber()}");
            $entityManager->persist($activityLog);
            
            $entityManager->flush();

            $this->addFlash('success', 'Order created successfully.');
            return $this->redirectToRoute('admin_order_index', [], Response::HTTP_SEE_OTHER);
        }

        // Get available products for the sidebar
        $availableProducts = $productRepository->findAvailableProducts();

        return $this->render('admin/order/new.html.twig', [
            'order' => $order,
            'form' => $form->createView(),
            'availableProducts' => $availableProducts,
        ]);
    }

    #[Route('/{id}', name: 'admin_order_show', methods: ['GET'])]
    public function show(Order $order): Response
    {
        return $this->render('admin/order/show.html.twig', [
            'order' => $order,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_order_edit', methods: ['GET', 'POST'])]
    #[Route('/{id}/edit', name: 'admin_order_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Order $order, EntityManagerInterface $entityManager): Response
    {
        $oldStatus = $order->getStatus();
        
        // Create form with all fields shown for manager
        $form = $this->createForm(OrderType::class, $order, [
            'show_user_field' => true,
            'show_products_field' => true,
            'show_status_field' => true,
        ]);
        
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Log status change if different
            if ($oldStatus !== $order->getStatus()) {
                $activityLog = new ActivityLog('update_order', $this->getUser(), $this->getClientIp(), 
                    "Changed order {$order->getOrderNumber()} status from {$oldStatus} to {$order->getStatus()}");
                $entityManager->persist($activityLog);
            } else {
                $activityLog = new ActivityLog('update_order', $this->getUser(), $this->getClientIp(), 
                    "Updated order: {$order->getOrderNumber()}");
                $entityManager->persist($activityLog);
            }
            
            $entityManager->flush();

            $this->addFlash('success', 'Order updated successfully.');
            return $this->redirectToRoute('admin_order_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/order/edit.html.twig', [
            'order' => $order,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'admin_order_delete', methods: ['POST'])]
    public function delete(Request $request, Order $order, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$order->getId(), $request->request->get('_token'))) {
            $orderNumber = $order->getOrderNumber();
            
            // Log activity before deletion
            $activityLog = new ActivityLog('delete_order', $this->getUser(), $this->getClientIp(), "Deleted order: {$orderNumber}");
            $entityManager->persist($activityLog);
            
            $entityManager->remove($order);
            $entityManager->flush();

            $this->addFlash('success', 'Order deleted successfully.');
        }

        return $this->redirectToRoute('admin_order_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/update-status', name: 'admin_order_update_status', methods: ['POST'])]
    public function updateStatus(Request $request, Order $order, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('update-status'.$order->getId(), $request->request->get('_token'))) {
            $newStatus = $request->request->get('status');
            $oldStatus = $order->getStatus();
            
            if (in_array($newStatus, ['pending', 'processing', 'completed', 'cancelled'])) {
                $order->setStatus($newStatus);
                
                // Log status change
                $activityLog = new ActivityLog('update_order', $this->getUser(), $this->getClientIp(), 
                    "Changed order {$order->getOrderNumber()} status from {$oldStatus} to {$newStatus}");
                $entityManager->persist($activityLog);
                
                $entityManager->flush();

                $this->addFlash('success', "Order status updated to {$newStatus}.");
            }
        }

        return $this->redirectToRoute('admin_order_show', ['id' => $order->getId()]);
    }

    private function getClientIp(): ?string
    {
        $request = $this->container->get('request_stack')->getCurrentRequest();
        return $request ? $request->getClientIp() : null;
    }
}