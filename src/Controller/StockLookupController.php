<?php

namespace App\Controller;

use App\Repository\ProductRepository;
use App\Repository\StockRepository;
use App\Repository\WarehouseRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/stock')]
class StockLookupController extends AbstractController
{
    #[Route('/nearest', name: 'app_stock_nearest', methods: ['GET'])]
    public function nearest(
        Request $request,
        WarehouseRepository $warehouses,
        ProductRepository $products,
        StockRepository $stocks
    ): Response {
        $warehouseId = $request->query->getInt('warehouse');
        $productId   = $request->query->getInt('product');

        $stock = null;
        if ($warehouseId && $productId) {
            $stock = $stocks->findNearestAvailableStock(
                $warehouseId,
                $productId
            );
        }

        return $this->render('stock/nearest.html.twig', [
            'warehouses' => $warehouses->findAll(),
            'products' => $products->findAll(),
            'selectedWarehouse' => $warehouseId,
            'selectedProduct' => $productId,
            'stock' => $stock,
        ]);
    }
}