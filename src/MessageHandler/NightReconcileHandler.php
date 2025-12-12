<?php

namespace App\MessageHandler;

use App\Message\NightReconcileMessage;
use App\Repository\StockRepository;
use App\Service\StockCacheService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class NightReconcileHandler
{
    public function __construct(
        private StockRepository $stockRepo,
        private StockCacheService $cache,
    ) {}

    public function __invoke(NightReconcileMessage $msg): void
    {
        // Для простоты: пока считаем глобально по SKU (без склада)
        $skus = $this->stockRepo->getAllSkus();

        foreach ($skus as $sku) {
            $qty = $this->stockRepo->getAvailableQuantityBySku($sku);
            $this->cache->setAvailableBySku($sku, $qty);
        }
    }
}
