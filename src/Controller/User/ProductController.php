<?php
// src/Controller/User/ProductController.php

namespace App\Controller\User;

use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/user/products')]
#[IsGranted('ROLE_USER')]
class ProductController extends AbstractController
{
    #[Route('/', name: 'user_product_index', methods: ['GET'])]
    public function index(ProductRepository $productRepository): Response
    {
        $products = $productRepository->findBy(['isActive' => true], ['name' => 'ASC']);

        return $this->render('user/product/index.html.twig', [
            'products' => $products,
        ]);
    }

    #[Route('/{id}', name: 'user_product_show', methods: ['GET'])]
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

        return $this->render('user/product/show.html.twig', [
            'product' => $product,
        ]);
    }

    #[Route('/category/{category}', name: 'user_product_by_category', methods: ['GET'])]
    public function byCategory(string $category, ProductRepository $productRepository): Response
    {
        $products = $productRepository->findBy([
            'category' => $category,
            'isActive' => true
        ], ['name' => 'ASC']);

        return $this->render('user/product/category.html.twig', [
            'products' => $products,
            'category' => $category,
        ]);
    }

    #[Route('/search', name: 'user_product_search', methods: ['GET'])]
    public function search(Request $request, ProductRepository $productRepository): Response
    {
        $query = $request->query->get('q', '');
        
        if (empty($query)) {
            return $this->redirectToRoute('user_product_index');
        }

        $products = $productRepository->search($query, true);

        return $this->render('user/product/search.html.twig', [
            'products' => $products,
            'query' => $query,
        ]);
    }

    #[Route('/limited-edition', name: 'user_product_limited', methods: ['GET'])]
    public function limitedEdition(ProductRepository $productRepository): Response
    {
        $products = $productRepository->findBy([
            'isLimited' => true,
            'isActive' => true
        ], ['name' => 'ASC']);

        return $this->render('user/product/limited.html.twig', [
            'products' => $products,
        ]);
    }
}