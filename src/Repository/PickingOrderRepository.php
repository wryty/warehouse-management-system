<?php

namespace App\Repository;

use App\Entity\PickingOrder;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PickingOrder>
 */
class PickingOrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PickingOrder::class);
    }

    // Пока ничего не добавляем — CRUD достаточно
}
