<?php
// src/Controller/Api/CustomerApiController.php

namespace App\Controller\Api;

use App\Repository\ProductRepository;
use App\Repository\OrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/customer')]
class CustomerApiController extends AbstractController
{
    #[Route('/products', name: 'api_customer_products', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function products(ProductRepository $products): JsonResponse
    {
        $items = [];
        foreach ($products->findAvailableProducts() as $p) {
            $items[] = [
                'id' => $p->getId(),
                'name' => $p->getName(),
                'price' => $p->getPrice(),
                'category' => $p->getCategory(),
                'stock' => $p->getCurrentStock(),
                'isLimited' => $p->getIsLimited(),
                'isActive' => $p->getIsActive(),
            ];
        }

        return $this->json($items);
    }

    #[Route('/products/{id}', name: 'api_customer_product', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function product(ProductRepository $products, int $id): JsonResponse
    {
        $p = $products->find($id);
        if (!$p || !$p->getIsActive()) {
            return $this->json(['error' => 'not_found'], 404);
        }

        return $this->json([
            'id' => $p->getId(),
            'name' => $p->getName(),
            'description' => $p->getDescription(),
            'price' => $p->getPrice(),
            'category' => $p->getCategory(),
            'stock' => $p->getCurrentStock(),
            'isLimited' => $p->getIsLimited(),
            'isActive' => $p->getIsActive(),
        ]);
    }

    #[Route('/orders', name: 'api_customer_orders', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function orders(OrderRepository $orders): JsonResponse
    {
        $user = $this->getUser();
        $data = [];
        foreach ($orders->findBy(['user' => $user], ['orderDate' => 'DESC']) as $o) {
            $data[] = [
                'id' => $o->getId(),
                'orderNumber' => $o->getOrderNumber(),
                'status' => $o->getStatus(),
                'total' => $o->getTotalPrice(),
                'date' => $o->getOrderDate()->format('c'),
            ];
        }

        return $this->json($data);
    }

    #[Route('/orders/{id}', name: 'api_customer_order', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function order(OrderRepository $orders, int $id): JsonResponse
    {
        $o = $orders->find($id);
        if (!$o || $o->getUser() !== $this->getUser()) {
            return $this->json(['error' => 'not_found'], 404);
        }

        $items = [];
        foreach ($o->getItems() as $item) {
            $items[] = [
                'product' => $item->getProduct()?->getName(),
                'quantity' => $item->getQuantity(),
                'price' => $item->getPrice(),
            ];
        }

        return $this->json([
            'id' => $o->getId(),
            'orderNumber' => $o->getOrderNumber(),
            'status' => $o->getStatus(),
            'total' => $o->getTotalPrice(),
            'date' => $o->getOrderDate()->format('c'),
            'items' => $items,
        ]);
    }

    #[Route('/profile', name: 'api_customer_profile', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function profile(): JsonResponse
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        return $this->json([
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'fullName' => $user->getFullName(),
            'phone' => $user->getPhone(),
            'address' => $user->getAddress(),
        ]);
    }

}
