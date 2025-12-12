<?php

namespace App\Service;

use App\Entity\Stock;
use App\Entity\StockMovement;
use App\Repository\StockRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

class StockShippingService
{
    public function __construct(
    private EntityManagerInterface $em,
    private StockRepository $stockRepository,
    private StockCacheService $cache,
    ) {}

    /**
     * Списывает qty ТОЛЬКО из зарезервированного (reservedQuantity),
     * распределяя по партиям FIFO/LIFO.
     */
    public function shipReservedByProduct(int $productId, int $qty, string $strategy = 'FIFO', ?string $refType = null, ?int $refId = null): void
    {
        if ($qty <= 0) {
            throw new \InvalidArgumentException('qty must be > 0');
        }

        $this->em->wrapInTransaction(function () use ($productId, $qty, $strategy, $refType, $refId) {
            $batches = $this->stockRepository->findReservedBatchesForProduct($productId, $strategy);

            $remaining = $qty;

            foreach ($batches as $batch) {
                if ($remaining <= 0) break;

                // ВАЖНО: берем блокировку строки
                /** @var Stock $stock */
                $stock = $this->em->find(Stock::class, $batch->getId(), LockMode::PESSIMISTIC_WRITE);
                if (!$stock) continue;

                $canShip = min($stock->getReservedQuantity(), $remaining);
                if ($canShip <= 0) continue;

                // уменьшаем резерв и фактический остаток
                $stock->setReservedQuantity($stock->getReservedQuantity() - $canShip);
                $stock->setQuantity($stock->getQuantity() - $canShip);

                // лог движения
                $mv = (new StockMovement())
                    ->setProduct($stock->getProduct())
                    ->setLocation($stock->getLocation())
                    ->setType(StockMovement::TYPE_SHIP)
                    ->setQuantityDelta(-$canShip)
                    ->setReservedDelta(-$canShip)
                    ->setRef($refType, $refId);

                $this->em->persist($mv);

                $remaining -= $canShip;
            }

            if ($remaining > 0) {
                throw new \RuntimeException("Not enough reserved stock to ship. Missing=$remaining");
            }
        });
        $product = $this->em->getRepository(\App\Entity\Product::class)->find($productId);
        if ($product) {
            $sku = $product->getSku();
            $avail = $this->stockRepository->getAvailableQuantityBySku($sku);
            $this->cache->setAvailableBySku($sku, $avail);
        }
    }
}
