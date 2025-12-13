<?php

namespace App\Controller;

use App\Entity\Stock;
use App\Form\StockType;
use App\Repository\StockRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\StockReservationService;
use Symfony\Component\HttpFoundation\JsonResponse;
use App\Service\StockShippingService;

#[Route('/stock')]
final class StockController extends AbstractController
{
    #[Route(name: 'app_stock_index', methods: ['GET'])]
    public function index(StockRepository $stockRepository): Response
    {
        return $this->render('stock/index.html.twig', [
            'stocks' => $stockRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_stock_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $stock = new Stock();
        $form = $this->createForm(StockType::class, $stock);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($stock);
            $entityManager->flush();

            return $this->redirectToRoute('app_stock_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('stock/new.html.twig', [
            'stock' => $stock,
            'form' => $form,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'app_stock_show', methods: ['GET'])]
    public function show(Stock $stock): Response
    {
        return $this->render('stock/show.html.twig', [
            'stock' => $stock,
        ]);
    }

    #[Route('/{id<\d+>}/edit', name: 'app_stock_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Stock $stock, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(StockType::class, $stock);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_stock_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('stock/edit.html.twig', [
            'stock' => $stock,
            'form' => $form,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'app_stock_delete', methods: ['POST'])]
    public function delete(Request $request, Stock $stock, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $stock->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($stock);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_stock_index', [], Response::HTTP_SEE_OTHER);
    }


    #[Route('/{id<\d+>}/reserve', name: 'app_stock_reserve', methods: ['POST'])]
    public function reserve(int $id, Request $request, StockReservationService $svc): JsonResponse
    {
        $qty = (int) $request->query->get('qty', 1);
        $svc->reserveFromStockId($id, $qty, 'manual', null);

        return $this->json(['ok' => true, 'stockId' => $id, 'reserved' => $qty]);
    }

    #[Route('/{id<\d+>}/unreserve', name: 'app_stock_unreserve', methods: ['POST'])]
    public function unreserve(int $id, Request $request, StockReservationService $svc): JsonResponse
    {
        $qty = (int) $request->query->get('qty', 1);
        $svc->unreserveFromStockId($id, $qty, 'manual', null);

        return $this->json(['ok' => true, 'stockId' => $id, 'unreserved' => $qty]);
    }

    #[Route('/ship/product/{productId}', name: 'app_stock_ship_product', methods: ['POST'])]
    public function shipProduct(int $productId, Request $request, StockShippingService $svc): JsonResponse
    {
        $qty = (int) $request->query->get('qty', 1);
        $strategy = (string) $request->query->get('strategy', 'FIFO');

        $svc->shipReservedByProduct($productId, $qty, $strategy, 'manual', null);

        return $this->json(['ok' => true, 'productId' => $productId, 'shipped' => $qty, 'strategy' => $strategy]);
    }


    


}
