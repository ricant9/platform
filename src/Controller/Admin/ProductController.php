<?php
// src/Controller/Admin/ProductController.php

namespace App\Controller\Admin;

use App\Entity\Product;
use App\Entity\Stock;
use App\Entity\ActivityLog;
use App\Form\ProductType;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/products')]
#[IsGranted('ROLE_ADMIN')]
class ProductController extends AbstractController
{
    #[Route('/', name: 'admin_product_index', methods: ['GET'])]
    public function index(ProductRepository $productRepository): Response
    {
        return $this->render('admin/product/index.html.twig', [
            'products' => $productRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'admin_product_new', methods: ['GET', 'POST'])]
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
            return $this->redirectToRoute('admin_product_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/product/new.html.twig', [
            'product' => $product,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'admin_product_show', methods: ['GET'])]
    public function show(Product $product): Response
    {
        return $this->render('admin/product/show.html.twig', [
            'product' => $product,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_product_edit', methods: ['GET', 'POST'])]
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
            return $this->redirectToRoute('admin_product_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/product/edit.html.twig', [
            'product' => $product,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'admin_product_delete', methods: ['POST'])]
    public function delete(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$product->getId(), $request->request->get('_token'))) {
            $productName = $product->getName();
            
            // Log activity before deletion
            $activityLog = new ActivityLog('delete_product', $this->getUser(), $this->getClientIp(), "Deleted product: {$productName}");
            $entityManager->persist($activityLog);
            
            $entityManager->remove($product);
            $entityManager->flush();

            $this->addFlash('success', 'Product deleted successfully.');
        }

        return $this->redirectToRoute('admin_product_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/toggle-active', name: 'admin_product_toggle_active', methods: ['POST'])]
    public function toggleActive(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('toggle-active'.$product->getId(), $request->request->get('_token'))) {
            $product->setIsActive(!$product->getIsActive());
            $product->setUpdatedAt(new \DateTime());
            
            $status = $product->getIsActive() ? 'activated' : 'deactivated';
            $activityLog = new ActivityLog('update_product', $this->getUser(), $this->getClientIp(), "Toggled product {$product->getName()} active status to " . ($product->getIsActive() ? 'active' : 'inactive'));
            $entityManager->persist($activityLog);
            
            $entityManager->flush();

                $status = $product->getIsActive() ? 'activated' : 'deactivated';
            $this->addFlash('success', "Product {$status} successfully.");
        }

        return $this->redirectToRoute('admin_product_index', [], Response::HTTP_SEE_OTHER);
    }

    private function getClientIp(): ?string
    {
        $request = $this->container->get('request_stack')->getCurrentRequest();
        return $request ? $request->getClientIp() : null;
    }
}