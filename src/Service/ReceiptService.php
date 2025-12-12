<?php

namespace App\Service;

use App\Entity\Receipt;
use App\Entity\Stock;
use App\Entity\StockMovement;
use App\Repository\StockRepository;
use Doctrine\ORM\EntityManagerInterface;

class ReceiptService
{
    public function __construct(
        private EntityManagerInterface $em,
        private StockRepository $stockRepo,
        private StockCacheService $cache,
    ) {}

    public function apply(Receipt $receipt): void
    {
        if ($receipt->getStatus() === Receipt::STATUS_DONE) {
            throw new \RuntimeException('Приёмка уже проведена');
        }

        $this->em->wrapInTransaction(function () use ($receipt) {
            foreach ($receipt->getLines() as $line) {
                if ($line->getQty() <= 0) continue;

                $stock = new Stock();
                $stock->setProduct($line->getProduct());
                $stock->setLocation($line->getLocation());
                $stock->setQuantity($line->getQty());
                $stock->setLotNumber($line->getLotNumber() ?: ('RCPT-' . $receipt->getId()));

                if ($line->getExpirationDate()) {
                    $stock->setExpirationDate($line->getExpirationDate());
                }

                $this->em->persist($stock);

                $m = new StockMovement();
                $m->setType(StockMovement::TYPE_RECEIPT);
                $m->setProduct($line->getProduct());
                $m->setLocation($line->getLocation());
                $m->setQuantityDelta($line->getQty());
                $m->setReservedDelta(0);
                $this->em->persist($m);
            }

            $receipt->setStatus(Receipt::STATUS_DONE);
            $this->em->flush();
        });

        // кэш по SKU
        $skus = [];
        foreach ($receipt->getLines() as $line) {
            $skus[$line->getProduct()->getSku()] = true;
        }
        foreach (array_keys($skus) as $sku) {
            $avail = $this->stockRepo->getAvailableQuantityBySku($sku);
            $this->cache->setAvailableBySku($sku, $avail);
        }
    }
}
