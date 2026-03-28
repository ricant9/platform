<?php
// src/Controller/Staff/StockController.php

namespace App\Controller\Staff;

use App\Repository\StockRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/staff/stocks')]
#[IsGranted('ROLE_STAFF')]
class StockController extends AbstractController
{
   #[Route('/', name: 'staff_stock_index', methods: ['GET'])]
    public function index(StockRepository $stockRepository): Response
    {
        return $this->render('staff/stock/index.html.twig', [
            'stocks' => $stockRepository->findAll(),
            'low_stocks' => $stockRepository->findLowStock(),
        ]);
    }
    #[Route('/low-stock', name: 'staff_stock_low', methods: ['GET'])]
    public function lowStock(StockRepository $stockRepository): Response
    {
        $lowStocks = $stockRepository->findLowStock();

        return $this->render('staff/stock/low.html.twig', [
            'low_stocks' => $lowStocks,
        ]);
    }

    #[Route('/out-of-stock', name: 'staff_stock_out', methods: ['GET'])]
    public function outOfStock(StockRepository $stockRepository): Response
    {
        $outOfStock = $stockRepository->findOutOfStock();

        return $this->render('staff/stock/out.html.twig', [
            'out_of_stock' => $outOfStock,
        ]);
    }
}