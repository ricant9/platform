<?php
// src/Controller/Manager/StockController.php

namespace App\Controller\Manager;

use App\Entity\Stock;
use App\Entity\ActivityLog;
use App\Form\StockType;
use App\Repository\StockRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/manager/stocks')]
#[IsGranted('ROLE_MANAGER')]
class StockController extends AbstractController
{
    #[Route('/', name: 'manager_stock_index', methods: ['GET'])]
    public function index(StockRepository $stockRepository): Response
    {
        return $this->render('manager/stock/index.html.twig', [
            'stocks' => $stockRepository->findAllWithProducts(),
            'low_stocks' => $stockRepository->findLowStock(),
        ]);
    }

    #[Route('/{id}/edit', name: 'manager_stock_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Stock $stock, EntityManagerInterface $entityManager): Response
    {
        $oldQuantity = $stock->getQuantity();
        $form = $this->createForm(StockType::class, $stock);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Log stock update
            $productName = $stock->getProduct()->getName();
            $newQuantity = $stock->getQuantity();
            $change = $newQuantity - $oldQuantity;
            
            $activityLog = new ActivityLog('update_stock', $this->getUser(), $this->getClientIp(), 
                "Updated stock for {$productName}: {$oldQuantity} → {$newQuantity} (Change: {$change})");
            $entityManager->persist($activityLog);
            
            $entityManager->flush();

            $this->addFlash('success', 'Stock updated successfully.');
            return $this->redirectToRoute('manager_stock_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('manager/stock/edit.html.twig', [
            'stock' => $stock,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/update-quantity', name: 'manager_stock_update_quantity', methods: ['POST'])]
    public function updateQuantity(Request $request, Stock $stock, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('update-quantity'.$stock->getId(), $request->request->get('_token'))) {
            $action = $request->request->get('action');
            $amount = (int) $request->request->get('amount', 0);
            $oldQuantity = $stock->getQuantity();

            if ($action === 'add' && $amount > 0) {
                $stock->addStock($amount);
            } elseif ($action === 'remove' && $amount > 0) {
                $stock->removeStock($amount);
            } elseif ($action === 'set') {
                $stock->setQuantity($amount);
            }

            // Log stock update
            $productName = $stock->getProduct()->getName();
            $newQuantity = $stock->getQuantity();
            $change = $newQuantity - $oldQuantity;
            
            $activityLog = new ActivityLog('update_stock', $this->getUser(), $this->getClientIp(), 
                "Updated stock for {$productName}: {$oldQuantity} → {$newQuantity} (Change: {$change})");
            $entityManager->persist($activityLog);
            
            $entityManager->flush();

            $this->addFlash('success', 'Stock quantity updated successfully.');
        }

        return $this->redirectToRoute('manager_stock_index');
    }

    private function getClientIp(): ?string
    {
        $request = $this->container->get('request_stack')->getCurrentRequest();
        return $request ? $request->getClientIp() : null;
    }
}