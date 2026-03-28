<?php
// src/Controller/User/OrderController.php

namespace App\Controller\User;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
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

#[Route('/user/orders')]
#[IsGranted('ROLE_USER')]
class OrderController extends AbstractController
{
    #[Route('/', name: 'user_order_index', methods: ['GET'])]
    public function index(OrderRepository $orderRepository): Response
    {
        $user = $this->getUser();
        $orders = $orderRepository->findBy(
            ['user' => $user],
            ['orderDate' => 'DESC']
        );

        return $this->render('user/order/index.html.twig', [
            'orders' => $orders,
        ]);
    }

    #[Route('/new', name: 'user_order_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, ProductRepository $productRepository): Response
    {
        $order = new Order();
        $order->setUser($this->getUser());
        
        // Pre-fill with user details
        $user = $this->getUser();
        if ($user->getPhone()) {
            $order->setNotes("Customer: {$user->getFullName()}, Phone: {$user->getPhone()}");
        }

        $form = $this->createForm(OrderType::class, $order, [
            'user' => $user,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Set order details
            $order->setUser($user);
            
            // Add selected products to order
            $selectedProducts = $form->get('products')->getData();
            $itemCount = 0;
            $totalPrice = '0.00';

            foreach ($selectedProducts as $productData) {
                $product = $productRepository->find($productData['product']);
                $quantity = $productData['quantity'];

                if ($product && $quantity > 0) {
                    $orderItem = new OrderItem();
                    $orderItem->initializeFromProduct($product, $quantity);
                    $order->addItem($orderItem);
                    
                    $itemCount += $quantity;
                    $totalPrice = bcadd($totalPrice, $orderItem->getTotalPrice(), 2);
                }
            }

            $order->setItemCount($itemCount);
            $order->setTotalPrice($totalPrice);

            $entityManager->persist($order);
            
            // Log activity
            $activityLog = new ActivityLog('create_order', $user, $this->getClientIp(), 
                "Created order: {$order->getOrderNumber()}");
            $entityManager->persist($activityLog);
            
            $entityManager->flush();

            $this->addFlash('success', 'Order placed successfully! Your order number is: ' . $order->getOrderNumber());
            return $this->redirectToRoute('user_order_show', ['id' => $order->getId()]);
        }

        // Get available products
        $availableProducts = $productRepository->findAvailableProducts();

        return $this->render('user/order/new.html.twig', [
            'order' => $order,
            'form' => $form,
            'available_products' => $availableProducts,
        ]);
    }

    #[Route('/{id}', name: 'user_order_show', methods: ['GET'])]
    public function show(Order $order): Response
    {
        // Security check - user can only view their own orders
        if ($order->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You can only view your own orders.');
        }

        return $this->render('user/order/show.html.twig', [
            'order' => $order,
        ]);
    }

    #[Route('/{id}/cancel', name: 'user_order_cancel', methods: ['POST'])]
    public function cancel(Request $request, Order $order, EntityManagerInterface $entityManager): Response
    {
        // Security check
        if ($order->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You can only cancel your own orders.');
        }

        if ($this->isCsrfTokenValid('cancel'.$order->getId(), $request->request->get('_token'))) {
            // Only allow cancelling pending orders
            if ($order->isPending()) {
                $order->setStatus('cancelled');
                
                // Log activity
                $activityLog = new ActivityLog('update_order', $this->getUser(), $this->getClientIp(), 
                    "Cancelled own order: {$order->getOrderNumber()}");
                $entityManager->persist($activityLog);
                
                $entityManager->flush();

                $this->addFlash('success', 'Order cancelled successfully.');
            } else {
                $this->addFlash('error', 'Only pending orders can be cancelled.');
            }
        }

        return $this->redirectToRoute('user_order_show', ['id' => $order->getId()]);
    }

    #[Route('/{id}/repeat', name: 'user_order_repeat', methods: ['GET'])]
    public function repeat(Order $order, EntityManagerInterface $entityManager, ProductRepository $productRepository): Response
    {
        // Security check
        if ($order->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You can only repeat your own orders.');
        }

        // Create a new order based on the old one
        $newOrder = new Order();
        $newOrder->setUser($this->getUser());
        $newOrder->setDeliveryType($order->getDeliveryType());
        $newOrder->setNotes("Repeat of order #{$order->getOrderNumber()}");

        // Copy items from old order
        foreach ($order->getItems() as $oldItem) {
            $product = $productRepository->find($oldItem->getProduct()->getId());
            
            if ($product && $product->getIsActive()) {
                $newItem = new OrderItem();
                $newItem->initializeFromProduct($product, $oldItem->getQuantity());
                $newOrder->addItem($newItem);
            }
        }

        // Update totals
        $itemCount = 0;
        $totalPrice = '0.00';
        
        foreach ($newOrder->getItems() as $item) {
            $itemCount += $item->getQuantity();
            $totalPrice = bcadd($totalPrice, $item->getTotalPrice(), 2);
        }

        $newOrder->setItemCount($itemCount);
        $newOrder->setTotalPrice($totalPrice);

        $entityManager->persist($newOrder);
        
        // Log activity
        $activityLog = new ActivityLog('create_order', $this->getUser(), $this->getClientIp(), 
            "Repeated order: {$order->getOrderNumber()} as {$newOrder->getOrderNumber()}");
        $entityManager->persist($activityLog);
        
        $entityManager->flush();

        $this->addFlash('success', 'Order repeated successfully! New order number: ' . $newOrder->getOrderNumber());
        return $this->redirectToRoute('user_order_show', ['id' => $newOrder->getId()]);
    }

    private function getClientIp(): ?string
    {
        $request = $this->container->get('request_stack')->getCurrentRequest();
        return $request ? $request->getClientIp() : null;
    }
}