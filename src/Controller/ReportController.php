<?php

namespace App\Controller;

use App\Repository\StockRepository;
use App\Repository\WarehouseRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/reports')]
class ReportController extends AbstractController
{
    #[Route('/availability', name: 'app_report_availability', methods: ['GET'])]
    public function availability(
        Request $request,
        WarehouseRepository $warehouses,
        StockRepository $stocks
    ): Response {
        $warehouseId = $request->query->getInt('warehouse');

        $data = [];
        if ($warehouseId > 0) {
            $data = $stocks->getAvailabilityByWarehouse($warehouseId);

            foreach ($data as &$row) {
                $row['available_qty'] =
                    (int)$row['total_qty'] - (int)$row['reserved_qty'];
            }
        }

        return $this->render('report/availability.html.twig', [
            'warehouses' => $warehouses->findAll(),
            'selectedWarehouse' => $warehouseId,
            'rows' => $data,
        ]);
    }
}