<?php

namespace App\Controller;

use App\Entity\Product;
use App\Entity\Warehouse;
use App\Entity\Location;
use App\Entity\Stock;
use App\Entity\PickingOrder;
use App\Entity\Inventory;
use App\Entity\Receipt;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        $stats = [
            'products' => $em->getRepository(Product::class)->count([]),
            'warehouses' => $em->getRepository(Warehouse::class)->count([]),
            'locations' => $em->getRepository(Location::class)->count([]),
            'stocks' => $em->getRepository(Stock::class)->count([]),
            'picking_orders' => $em->getRepository(PickingOrder::class)->count([]),
            'inventories' => $em->getRepository(Inventory::class)->count([]),
            'receipts' => $em->getRepository(Receipt::class)->count([]),
        ];

        return $this->render('dashboard/index.html.twig', [
            'stats' => $stats,
        ]);
    }
}