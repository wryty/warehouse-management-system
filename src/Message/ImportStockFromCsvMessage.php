<?php

namespace App\Message;

class ImportStockFromCsvMessage
{
    public function __construct(
        public readonly string $filePath,
        public readonly ?int $warehouseId = null
    ) {}
}
