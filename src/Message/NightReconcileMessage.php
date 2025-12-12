<?php

namespace App\Message;

class NightReconcileMessage
{
    public function __construct(public readonly ?int $warehouseId = null) {}
}
