<?php

namespace App\Service;

use App\Entity\PickingOrder;
use App\Repository\StockRepository;
use App\Repository\StockMovementRepository;
use Doctrine\ORM\EntityManagerInterface;

class PickingOrderWorkflowService
{
    public function __construct(
        private EntityManagerInterface $em,
        private StockRepository $stockRepository,
        private StockMovementRepository $movementRepo,
        private StockReservationService $reservationService,
        private StockShippingService $shippingService,
    ) {}

    public function reserve(PickingOrder $order, string $strategy = 'FIFO'): void
    {
        if ($order->getStatus() !== PickingOrder::STATUS_NEW) {
            throw new \RuntimeException('Order must be NEW to reserve');
        }

        foreach ($order->getItems() as $item) {
            $remaining = $item->getQuantity();

            $batches = strtoupper($strategy) === 'LIFO'
                ? $this->stockRepository->findBatchesForProductLIFO($item->getProduct()->getId())
                : $this->stockRepository->findBatchesForProductFIFO($item->getProduct()->getId());

            foreach ($batches as $stock) {
                if ($remaining <= 0) break;

                $can = min($stock->getAvailableQuantity(), $remaining);
                if ($can <= 0) continue;

                $this->reservationService->reserveFromStockId(
                    $stock->getId(),
                    $can,
                    'order',
                    $order->getId()
                );

                $remaining -= $can;
            }

            if ($remaining > 0) {
                throw new \RuntimeException('Not enough available stock to reserve order');
            }
        }

        $order->setStatus(PickingOrder::STATUS_RESERVED);
        $this->em->flush();
    }

    public function complete(PickingOrder $order, string $strategy = 'FIFO'): void
    {
        if ($order->getStatus() !== PickingOrder::STATUS_RESERVED) {
            throw new \RuntimeException('Order must be RESERVED to complete');
        }

        foreach ($order->getItems() as $item) {
            $this->shippingService->shipReservedByProduct(
                $item->getProduct()->getId(),
                $item->getQuantity(),
                $strategy,
                'order',
                $order->getId()
            );
        }

        $order->setStatus(PickingOrder::STATUS_COMPLETED);
        $this->em->flush();
    }

    public function cancel(PickingOrder $order): void
    {
        if (!in_array($order->getStatus(), [PickingOrder::STATUS_NEW, PickingOrder::STATUS_RESERVED], true)) {
            throw new \RuntimeException('Only NEW or RESERVED order can be cancelled');
        }

        // Если заказ уже RESERVED — снимаем остатки из резерва
        if ($order->getStatus() === PickingOrder::STATUS_RESERVED) {
            foreach ($order->getItems() as $item) {
                $netReserved = $this->movementRepo->getNetReservedByOrderAndProduct(
                    $order->getId(),
                    $item->getProduct()->getId()
                );

                // netReserved может быть 0 если уже отгружено (но тогда статус был бы COMPLETED)
                if ($netReserved <= 0) continue;

                // Снять резерв нужно с конкретных партий, где reservedQuantity > 0
                $reservedBatches = $this->stockRepository->findReservedBatchesForProduct(
                    $item->getProduct()->getId(),
                    'FIFO'
                );

                $remaining = $netReserved;

                foreach ($reservedBatches as $stock) {
                    if ($remaining <= 0) break;

                    $can = min($stock->getReservedQuantity(), $remaining);
                    if ($can <= 0) continue;

                    $this->reservationService->unreserveFromStockId(
                        $stock->getId(),
                        $can,
                        'order',
                        $order->getId()
                    );

                    $remaining -= $can;
                }

                if ($remaining > 0) {
                    throw new \RuntimeException('Cancel failed: not enough reserved batches to unreserve');
                }
            }
        }

        $order->setStatus(PickingOrder::STATUS_CANCELLED);
        $this->em->flush();
    }
}
