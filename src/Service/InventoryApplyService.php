<?php

namespace App\Service;

use App\Entity\Inventory;
use App\Entity\Stock;
use App\Entity\StockMovement;
use App\Repository\StockRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\LockMode;

class InventoryApplyService
{
    public function __construct(
        private EntityManagerInterface $em,
        private StockRepository $stockRepo,
        private StockCacheService $cache,
    ) {}

    public function apply(Inventory $inventory): void
    {
        if ($inventory->getStatus() === Inventory::STATUS_DONE) {
            throw new \RuntimeException('Инвентаризация уже проведена');
        }

        $this->em->wrapInTransaction(function () use ($inventory) {

            foreach ($inventory->getLines() as $line) {
                if ($line->getCountedQty() === null) {
                    // Можно запретить проведение без полного ввода
                    throw new \RuntimeException('Нельзя провести: не везде введён факт');
                }

                $expected = $line->getExpectedQty();
                $counted  = (int)$line->getCountedQty();
                $delta    = $counted - $expected;

                if ($delta === 0) {
                    continue;
                }

                // Блокируем строку локации как "якорь", чтобы два проведения не пересеклись
                $this->em->lock($line->getLocation(), LockMode::PESSIMISTIC_READ);

                if ($delta > 0) {
                    // Нужно ДОБАВИТЬ товар на локацию: создаём отдельный Stock (инвентаризационная партия)
                    $stock = new Stock();
                    $stock->setLocation($line->getLocation());
                    $stock->setProduct($line->getProduct());
                    $stock->setQuantity($delta);
                    $stock->setLotNumber('INV-' . $inventory->getId());

                    $this->em->persist($stock);

                    $this->logAdjust($inventory, $line->getProduct()->getId(), $line->getLocation()->getId(), $delta);
                } else {
                    // Нужно УМЕНЬШИТЬ товар: списываем с существующих остатков FIFO
                    $toRemove = -$delta;

                    $batches = $this->stockRepo->findBatchesByLocationProductFIFO(
                        $line->getLocation()->getId(),
                        $line->getProduct()->getId()
                    );

                    foreach ($batches as $batch) {
                        if ($toRemove <= 0) break;

                        // ВАЖНО: не трогаем зарезервированное
                        $availableInBatch = $batch->getQuantity() - $batch->getReservedQuantity();
                        if ($availableInBatch <= 0) continue;

                        $take = min($availableInBatch, $toRemove);

                        // блокируем конкретный остаток
                        $this->em->lock($batch, LockMode::PESSIMISTIC_WRITE);

                        $batch->setQuantity($batch->getQuantity() - $take);
                        $toRemove -= $take;
                    }

                    if ($toRemove > 0) {
                        throw new \RuntimeException('Нельзя списать: недостаточно свободного количества (возможно есть резервы)');
                    }

                    $this->logAdjust($inventory, $line->getProduct()->getId(), $line->getLocation()->getId(), $delta);
                }
            }

            $inventory->setStatus(Inventory::STATUS_DONE);
            $this->em->flush();
        });

        // Обновляем кэш по SKU (после транзакции)
        $touchedSkus = [];
        foreach ($inventory->getLines() as $line) {
            if ($line->getCountedQty() === null) continue;
            $delta = ((int)$line->getCountedQty()) - $line->getExpectedQty();
            if ($delta !== 0) {
                $touchedSkus[$line->getProduct()->getSku()] = true;
            }
        }

        foreach (array_keys($touchedSkus) as $sku) {
            $avail = $this->stockRepo->getAvailableQuantityBySku($sku);
            $this->cache->setAvailableBySku($sku, $avail);
        }
    }

    private function logAdjust(Inventory $inventory, int $productId, int $locationId, int $delta): void
    {
        $product = $this->em->getRepository(\App\Entity\Product::class)->find($productId);
        $location = $this->em->getRepository(\App\Entity\Location::class)->find($locationId);

        $m = new StockMovement();
        $m->setType(StockMovement::TYPE_ADJUST);
        $m->setProduct($product);
        $m->setLocation($location);
        $m->setQuantityDelta($delta);
        $m->setReservedDelta(0);
        $this->em->persist($m);
    }
}
