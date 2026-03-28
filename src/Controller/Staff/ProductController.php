<?php
// src/Controller/Staff/ProductController.php

namespace App\Controller\Staff;

use App\Entity\Product;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/staff/products')]
#[IsGranted('ROLE_STAFF')]
class ProductController extends AbstractController
{
    #[Route('/', name: 'staff_product_index', methods: ['GET'])]
    public function index(ProductRepository $productRepository): Response
    {
        $products = $productRepository->findBy(['isActive' => true], ['name' => 'ASC']);

        return $this->render('staff/product/index.html.twig', [
            'products' => $products,
        ]);
    }

    #[Route('/{id}', name: 'staff_product_show', methods: ['GET'])]
    public function show($id, ProductRepository $productRepository): Response
    {
        $product = $productRepository->find($id);

        if (!$product) {
            throw $this->createNotFoundException('Product not found');
        }

        // Check if product is active
        if (!$product->getIsActive()) {
            $this->addFlash('warning', 'This product is not currently available.');
        }

        return $this->render('staff/product/show.html.twig', [
            'product' => $product,
        ]);
    }

    #[Route('/{id}/toggle-active', name: 'staff_product_toggle_active', methods: ['POST'])]
    public function toggleActive(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('toggle-active'.$product->getId(), $request->request->get('_token'))) {
            $product->setIsActive(!$product->getIsActive());
            
            $entityManager->flush();

            $status = $product->getIsActive() ? 'activated' : 'deactivated';
            $this->addFlash('success', "Product {$status} successfully.");
        }

        return $this->redirectToRoute('staff_product_index');
    }

    #[Route('/category/{category}', name: 'staff_product_by_category', methods: ['GET'])]
    public function byCategory(string $category, ProductRepository $productRepository): Response
    {
        $products = $productRepository->findBy([
            'category' => $category,
            'isActive' => true
        ], ['name' => 'ASC']);

        return $this->render('staff/product/category.html.twig', [
            'products' => $products,
            'category' => $category,
        ]);
    }

    #[Route('/search', name: 'staff_product_search', methods: ['GET'])]
    public function search(Request $request, ProductRepository $productRepository): Response
    {
        $query = $request->query->get('q', '');
        
        if (empty($query)) {
            return $this->redirectToRoute('staff_product_index');
        }

        $products = $productRepository->search($query, true);

        return $this->render('staff/product/search.html.twig', [
            'products' => $products,
            'query' => $query,
        ]);
    }
}