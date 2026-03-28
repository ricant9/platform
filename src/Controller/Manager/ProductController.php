<?php
// src/Controller/Manager/ProductController.php

namespace App\Controller\Manager;

use App\Entity\Product;
use App\Entity\ActivityLog;
use App\Entity\Stock;
use App\Form\ProductType;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/manager/products')]
#[IsGranted('ROLE_MANAGER')]
class ProductController extends AbstractController
{
    #[Route('/', name: 'manager_product_index', methods: ['GET'])]
    public function index(ProductRepository $productRepository): Response
    {
        return $this->render('manager/product/index.html.twig', [
            'products' => $productRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'manager_product_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $product = new Product();
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($product);
            
            // Create initial stock entry
            $stock = new Stock();
            $stock->setProduct($product);
            $stock->setQuantity(0);
            $entityManager->persist($stock);
            
            // Log activity
            $activityLog = new ActivityLog('create_product', $this->getUser(), $this->getClientIp(), "Created product: {$product->getName()}");
            $entityManager->persist($activityLog);
            
            $entityManager->flush();

            $this->addFlash('success', 'Product created successfully.');
            return $this->redirectToRoute('manager_product_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('manager/product/new.html.twig', [
            'product' => $product,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'manager_product_show', methods: ['GET'])]
    public function show(Product $product): Response
    {
        return $this->render('manager/product/show.html.twig', [
            'product' => $product,
        ]);
    }

    #[Route('/{id}/edit', name: 'manager_product_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $product->setUpdatedAt(new \DateTime());
            
            // Log activity
            $activityLog = new ActivityLog('update_product', $this->getUser(), $this->getClientIp(), "Updated product: {$product->getName()}");
            $entityManager->persist($activityLog);
            
            $entityManager->flush();

            $this->addFlash('success', 'Product updated successfully.');
            return $this->redirectToRoute('manager_product_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('manager/product/edit.html.twig', [
            'product' => $product,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/toggle-active', name: 'manager_product_toggle_active', methods: ['POST'])]
    public function toggleActive(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('toggle-active'.$product->getId(), $request->request->get('_token'))) {
            $product->setIsActive(!$product->getIsActive());
            $product->setUpdatedAt(new \DateTime());
            
            $status = $product->getIsActive() ? 'activated' : 'deactivated';
            $activityLog = new ActivityLog('update_product', $this->getUser(), $this->getClientIp(), "{$status} product: {$product->getName()}");
            $entityManager->persist($activityLog);
            
            $entityManager->flush();

            $this->addFlash('success', "Product {$status} successfully.");
        }

        return $this->redirectToRoute('manager_product_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/delete', name: 'manager_product_delete', methods: ['POST'])]
    public function delete(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        // Check if product has associated orders
        if ($this->hasAssociatedOrders($product, $entityManager)) {
            $this->addFlash('error', 'Cannot delete product because it has associated orders. Please deactivate it instead.');
            return $this->redirectToRoute('manager_product_index', [], Response::HTTP_SEE_OTHER);
        }

        if ($this->isCsrfTokenValid('delete'.$product->getId(), $request->request->get('_token'))) {
            // Log activity before deletion
            $activityLog = new ActivityLog('delete_product', $this->getUser(), $this->getClientIp(), "Deleted product: {$product->getName()}");
            $entityManager->persist($activityLog);
            
            // Remove product (Stock will be automatically removed due to cascade: ['persist', 'remove'])
            $entityManager->remove($product);
            $entityManager->flush();
            
            $this->addFlash('success', 'Product deleted successfully.');
        } else {
            $this->addFlash('error', 'Invalid CSRF token.');
        }
        
        return $this->redirectToRoute('manager_product_index', [], Response::HTTP_SEE_OTHER);
    }

    private function hasAssociatedOrders(Product $product, EntityManagerInterface $entityManager): bool
    {
        // Check if there are any OrderItems associated with this product
        $orderItemRepository = $entityManager->getRepository(\App\Entity\OrderItem::class);
        $orderItems = $orderItemRepository->findBy(['product' => $product]);
        
        return !empty($orderItems);
    }

    private function getClientIp(): ?string
    {
        $request = $this->container->get('request_stack')->getCurrentRequest();
        return $request ? $request->getClientIp() : null;
    }
}