<?php

namespace App\Service;

use App\Entity\Inventory;
use App\Entity\InventoryLine;
use App\Repository\LocationRepository;
use App\Repository\ProductRepository;
use App\Repository\StockRepository;
use Doctrine\ORM\EntityManagerInterface;

class InventoryService
{
    public function __construct(
        private EntityManagerInterface $em,
        private StockRepository $stockRepo,
        private LocationRepository $locationRepo,
        private ProductRepository $productRepo,
    ) {}

    public function generateLines(Inventory $inventory): int
    {
        if (!$inventory->getWarehouse()) {
            throw new \RuntimeException('Склад не выбран');
        }

        // если уже есть строки — не генерим повторно
        if (count($inventory->getLines()) > 0) {
            return 0;
        }

        $rows = $this->stockRepo->getExpectedByWarehouse($inventory->getWarehouse()->getId());
        $count = 0;

        foreach ($rows as $r) {
            $location = $this->locationRepo->find($r['locationId']);
            $product = $this->productRepo->find($r['productId']);
            if (!$location || !$product) {
                continue;
            }

            $line = new InventoryLine();
            $line->setInventory($inventory);
            $line->setLocation($location);
            $line->setProduct($product);
            $line->setExpectedQty((int)$r['expectedQty']);
            $line->setCountedQty(null);

            $inventory->addLine($line);
            $this->em->persist($line);
            $count++;
        }

        $inventory->setStatus(\App\Entity\Inventory::STATUS_IN_PROGRESS);
        $this->em->flush();

        return $count;
    }
}
