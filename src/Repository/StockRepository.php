<?php
namespace App\Repository;

use App\Entity\Stock;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class StockRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Stock::class);
    }

    /**
     * Доступное = quantity - reservedQuantity
     */
    public function getAvailableQuantityByProductAndWarehouse(int $productId, int $warehouseId): int
    {
        $qb = $this->createQueryBuilder('s')
            ->select('COALESCE(SUM(s.quantity - s.reservedQuantity), 0) as total')
            ->join('s.location', 'l')
            ->join('l.warehouse', 'w')
            ->where('s.product = :pid')
            ->andWhere('w.id = :wid')
            ->setParameters(['pid' => $productId, 'wid' => $warehouseId]);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * FIFO партии с положительным доступным
     */
    public function findBatchesForProductFIFO(int $productId): array
    {
        return $this->createQueryBuilder('s')
            ->where('s.product = :pid')
            ->andWhere('(s.quantity - s.reservedQuantity) > 0')
            ->setParameter('pid', $productId)
            ->orderBy('s.receivedAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * LIFO партии с положительным доступным
     */
    public function findBatchesForProductLIFO(int $productId): array
    {
        return $this->createQueryBuilder('s')
            ->where('s.product = :pid')
            ->andWhere('(s.quantity - s.reservedQuantity) > 0')
            ->setParameter('pid', $productId)
            ->orderBy('s.receivedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Партии, из которых можно ОТГРУЖАТЬ (т.е. есть резерв)
     * FIFO/LIFO по receivedAt.
     */
    public function findReservedBatchesForProduct(int $productId, string $strategy = 'FIFO'): array
    {
        $dir = strtoupper($strategy) === 'LIFO' ? 'DESC' : 'ASC';

        return $this->createQueryBuilder('s')
            ->where('s.product = :pid')
            ->andWhere('s.reservedQuantity > 0')
            ->setParameter('pid', $productId)
            ->orderBy('s.receivedAt', $dir)
            ->getQuery()
            ->getResult();
    }

    public function getAvailableQuantityBySku(string $sku): int
    {
        return (int)$this->createQueryBuilder('s')
            ->select('COALESCE(SUM(s.quantity - s.reservedQuantity), 0)')
            ->join('s.product', 'p')
            ->where('p.sku = :sku')
            ->setParameter('sku', $sku)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function getAllSkus(): array
    {
        return array_map(
            fn($r) => $r['sku'],
            $this->getEntityManager()->createQueryBuilder()
                ->select('DISTINCT p.sku AS sku')
                ->from(\App\Entity\Product::class, 'p')
                ->getQuery()
                ->getArrayResult()
        );
    }

    public function getExpectedByWarehouse(int $warehouseId): array
    {
        // returns rows: [locationId, fullCode, productId, sku, name, expectedQty]
        $qb = $this->createQueryBuilder('s')
            ->select('l.id AS locationId, l.fullCode AS fullCode, p.id AS productId, p.sku AS sku, p.name AS name, SUM(s.quantity) AS expectedQty')
            ->join('s.location', 'l')
            ->join('l.warehouse', 'w')
            ->join('s.product', 'p')
            ->where('w.id = :wid')
            ->setParameter('wid', $warehouseId)
            ->groupBy('l.id, l.fullCode, p.id, p.sku, p.name')
            ->orderBy('l.fullCode', 'ASC')
            ->addOrderBy('p.sku', 'ASC');

        $rows = $qb->getQuery()->getArrayResult();
        foreach ($rows as &$r) {
            $r['expectedQty'] = (int)$r['expectedQty'];
            $r['locationId'] = (int)$r['locationId'];
            $r['productId'] = (int)$r['productId'];
        }
        return $rows;
    }

    public function findBatchesByLocationProductFIFO(int $locationId, int $productId): array
    {
        return $this->createQueryBuilder('s')
            ->join('s.location', 'l')
            ->join('s.product', 'p')
            ->where('l.id = :lid')
            ->andWhere('p.id = :pid')
            ->andWhere('s.quantity > 0')
            ->orderBy('s.createdAt', 'ASC')
            ->setParameter('lid', $locationId)
            ->setParameter('pid', $productId)
            ->getQuery()
            ->getResult();
    }

    public function getAvailabilityByWarehouse(int $warehouseId): array
    {
        return $this->createQueryBuilder('s')
            ->select('
                p.id AS product_id,
                p.sku AS sku,
                p.name AS name,
                SUM(s.quantity) AS total_qty,
                SUM(s.reservedQuantity) AS reserved_qty
            ')
            ->join('s.product', 'p')
            ->join('s.location', 'l')
            ->join('l.warehouse', 'w')
            ->where('w.id = :wid')
            ->groupBy('p.id, p.sku, p.name')
            ->setParameter('wid', $warehouseId)
            ->orderBy('p.sku', 'ASC')
            ->getQuery()
            ->getArrayResult();
    }

    public function findNearestAvailableStock(
        int $warehouseId,
        int $productId
    ): ?Stock {
        return $this->createQueryBuilder('s')
            ->join('s.location', 'l')
            ->join('l.warehouse', 'w')
            ->andWhere('w.id = :wid')
            ->andWhere('s.product = :pid')
            ->andWhere('(s.quantity - s.reservedQuantity) > 0')
            ->setParameter('wid', $warehouseId)
            ->setParameter('pid', $productId)
            ->orderBy('l.zone', 'ASC')
            ->addOrderBy('l.rowCode', 'ASC')
            ->addOrderBy('l.rack', 'ASC')
            ->addOrderBy('l.cell', 'ASC')
            ->addOrderBy('s.createdAt', 'ASC') // FIFO
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

}
