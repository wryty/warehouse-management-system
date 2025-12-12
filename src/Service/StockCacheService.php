<?php

namespace App\Service;

use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class StockCacheService
{
    public function __construct(private CacheInterface $cache) {}

    public function setAvailableBySku(string $sku, int $qty): void
    {
        $this->cache->delete($this->key($sku));
        $this->cache->get($this->key($sku), function (ItemInterface $item) use ($qty) {
            $item->expiresAfter(86400); // 1 день
            return $qty;
        });
    }

    public function getAvailableBySku(string $sku): ?int
    {
        return $this->cache->get($this->key($sku), function (ItemInterface $item) {
            $item->expiresAfter(60);
            return null;
        });
    }

    private function key(string $sku): string
    {
        return 'avail_sku_' . strtolower($sku);
    }

    public function refreshSku(string $sku, int $qty): void
    {
        $this->setAvailableBySku($sku, $qty);
    }
}
