<?php

namespace App\Service;

use App\Entity\PickingOrder;
use App\Entity\PickingOrderItem;
use App\Repository\StockRepository;
use Doctrine\ORM\EntityManagerInterface;

class PickingOrderService
{
    public function __construct(
        private EntityManagerInterface $em,
        private StockRepository $stockRepository,
        private StockReservationService $reservationService,
        private StockShippingService $shippingService,
    ) {}

    public function create(array $items): PickingOrder
    {
        $order = new PickingOrder();

        foreach ($items as [$product, $qty]) {
            $item = (new PickingOrderItem())
                ->setProduct($product)
                ->setQuantity($qty);

            $order->addItem($item);
        }

        $this->em->persist($order);
        $this->em->flush();

        return $order;
    }

    public function reserve(PickingOrder $order): void
    {
        foreach ($order->getItems() as $item) {
            $batches = $this->stockRepository
                ->findBatchesForProductFIFO($item->getProduct()->getId());

            $remaining = $item->getQuantity();

            foreach ($batches as $stock) {
                if ($remaining <= 0) break;

                $can = min($stock->getAvailableQuantity(), $remaining);
                if ($can <= 0) continue;

                $this->reservationService
                    ->reserveFromStockId($stock->getId(), $can, 'order', $order->getId());

                $remaining -= $can;
            }

            if ($remaining > 0) {
                throw new \RuntimeException('Not enough stock for reservation');
            }
        }

        $order->setStatus(PickingOrder::STATUS_RESERVED);
        $this->em->flush();
    }

    public function complete(PickingOrder $order): void
    {
        foreach ($order->getItems() as $item) {
            $this->shippingService->shipReservedByProduct(
                $item->getProduct()->getId(),
                $item->getQuantity(),
                'FIFO',
                'order',
                $order->getId()
            );
        }

        $order->setStatus(PickingOrder::STATUS_COMPLETED);
        $this->em->flush();
    }

    public function cancel(PickingOrder $order): void
    {
        foreach ($order->getItems() as $item) {
            // можно сделать bulk-unreserve, но пока ок
        }

        $order->setStatus(PickingOrder::STATUS_CANCELLED);
        $this->em->flush();
    }
}
