<?php

namespace App\Repository;

use App\Entity\StockMovement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<StockMovement>
 */
class StockMovementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StockMovement::class);
    }

    /**
     * Сумма резервов по заказу и товару: сколько было зарезервировано (RESERVE - UNRESERVE - SHIP).
     */
    public function getNetReservedByOrderAndProduct(int $orderId, int $productId): int
    {
        $qb = $this->createQueryBuilder('m')
            ->select('COALESCE(SUM(m.reservedDelta), 0)')
            ->where('m.refType = :rt')
            ->andWhere('m.refId = :rid')
            ->andWhere('m.product = :pid')
            ->setParameter('rt', 'order')
            ->setParameter('rid', $orderId)
            ->setParameter('pid', $productId);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }


    public function getReserveRouteForOrder(int $orderId): array
    {
        $rows = $this->createQueryBuilder('m')
            ->select('l.fullCode AS fullCode, p.name AS productName, SUM(m.reservedDelta) AS qty')
            ->join('m.location', 'l')
            ->join('m.product', 'p')
            ->where('m.refType = :rt')
            ->andWhere('m.refId = :rid')
            ->andWhere('m.type = :type')
            ->setParameter('rt', 'order')
            ->setParameter('rid', $orderId)
            ->setParameter('type', \App\Entity\StockMovement::TYPE_RESERVE)
            ->groupBy('l.fullCode, p.name')
            ->orderBy('l.fullCode', 'ASC')
            ->getQuery()
            ->getArrayResult();

        foreach ($rows as &$r) {
            $r['qty'] = (int)$r['qty'];
        }

        return $rows;
    }
}
