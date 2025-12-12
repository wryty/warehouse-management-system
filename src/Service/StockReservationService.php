<?php

namespace App\Service;

use App\Entity\Stock;
use App\Entity\StockMovement;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\StockRepository;

class StockReservationService
{
    public function __construct(
    private EntityManagerInterface $em,
    private StockRepository $stockRepository,
    private StockCacheService $cache,
    ) {}

    public function reserveFromStockId(int $stockId, int $qty, ?string $refType = null, ?int $refId = null): void
    {
        $this->em->wrapInTransaction(function () use ($stockId, $qty, $refType, $refId) {
            /** @var Stock|null $stock */
            $stock = $this->em->find(Stock::class, $stockId, LockMode::PESSIMISTIC_WRITE);
            if (!$stock) {
                throw new \RuntimeException("Stock #$stockId not found");
            }

            if ($qty <= 0) {
                throw new \InvalidArgumentException("qty must be > 0");
            }

            if ($stock->getAvailableQuantity() < $qty) {
                throw new \RuntimeException("Not enough available stock. Available={$stock->getAvailableQuantity()}");
            }

            $stock->reserve($qty);

            $mv = (new StockMovement())
                ->setProduct($stock->getProduct())
                ->setLocation($stock->getLocation())
                ->setType(StockMovement::TYPE_RESERVE)
                ->setQuantityDelta(0)
                ->setReservedDelta(+$qty)
                ->setRef($refType, $refId);

            $this->em->persist($mv);
            // flush сделает wrapInTransaction

            $sku = $stock->getProduct()->getSku();
            $qty = $this->stockRepository->getAvailableQuantityBySku($sku);
            $this->cache->setAvailableBySku($sku, $qty);

        });

        
    }

    public function unreserveFromStockId(int $stockId, int $qty, ?string $refType = null, ?int $refId = null): void
    {
        $this->em->wrapInTransaction(function () use ($stockId, $qty, $refType, $refId) {
            /** @var Stock|null $stock */
            $stock = $this->em->find(Stock::class, $stockId, LockMode::PESSIMISTIC_WRITE);
            if (!$stock) {
                throw new \RuntimeException("Stock #$stockId not found");
            }

            if ($qty <= 0) {
                throw new \InvalidArgumentException("qty must be > 0");
            }

            if ($stock->getReservedQuantity() < $qty) {
                throw new \RuntimeException("Not enough reserved stock. Reserved={$stock->getReservedQuantity()}");
            }

            $stock->unreserve($qty);

            $mv = (new StockMovement())
                ->setProduct($stock->getProduct())
                ->setLocation($stock->getLocation())
                ->setType(StockMovement::TYPE_UNRESERVE)
                ->setQuantityDelta(0)
                ->setReservedDelta(-$qty)
                ->setRef($refType, $refId);

            $this->em->persist($mv);

            $sku = $stock->getProduct()->getSku();
            $qty = $this->stockRepository->getAvailableQuantityBySku($sku);
            $this->cache->setAvailableBySku($sku, $qty);

        });
    }
}
