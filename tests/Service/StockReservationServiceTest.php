<?php

namespace App\Tests\Service;

use App\Entity\Product;
use App\Entity\Stock;
use App\Entity\Location;
use App\Entity\Warehouse;
use App\Service\StockReservationService;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class StockReservationServiceTest extends KernelTestCase
{
    public function testReserveStock(): void
    {
        self::bootKernel();
        $em = self::getContainer()->get('doctrine')->getManager();

        $warehouse = (new Warehouse())
            ->setName('Test WH')
            ->setCode('T1');

        $location = (new Location())
            ->setWarehouse($warehouse)
            ->setZone('A')
            ->setRowCode('1')
            ->setRack('1');

        $product = (new Product())
            ->setSku('TEST-1')
            ->setName('Test Product');

        $stock = (new Stock())
            ->setProduct($product)
            ->setLocation($location)
            ->setQuantity(10);

        $em->persist($warehouse);
        $em->persist($location);
        $em->persist($product);
        $em->persist($stock);
        $em->flush();

        $service = self::getContainer()->get(StockReservationService::class);
        $service->reserveFromStockId($stock->getId(), 5);

        $em->refresh($stock);

        $this->assertEquals(10, $stock->getQuantity());
        $this->assertEquals(5, $stock->getReservedQuantity());
    }
}