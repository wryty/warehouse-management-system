<?php

namespace App\MessageHandler;

use App\Entity\Location;
use App\Entity\Product;
use App\Entity\Stock;
use App\Message\ImportStockFromCsvMessage;
use App\Repository\LocationRepository;
use App\Repository\ProductRepository;
use App\Repository\WarehouseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class ImportStockFromCsvHandler
{
    public function __construct(
        private EntityManagerInterface $em,
        private ProductRepository $productRepo,
        private LocationRepository $locationRepo,
        private WarehouseRepository $warehouseRepo,
    ) {}

    public function __invoke(ImportStockFromCsvMessage $msg): void
    {
        if (!is_file($msg->filePath)) {
            throw new \RuntimeException("CSV not found: {$msg->filePath}");
        }

        $warehouse = null;
        if ($msg->warehouseId) {
            $warehouse = $this->warehouseRepo->find($msg->warehouseId);
            if (!$warehouse) {
                throw new \RuntimeException("Warehouse not found: {$msg->warehouseId}");
            }
        }

        $fh = fopen($msg->filePath, 'r');
        if (!$fh) {
            throw new \RuntimeException("Cannot open CSV: {$msg->filePath}");
        }

        // Ожидаем CSV с заголовком:
        // sku,location_fullcode,quantity,lot,expiration_date(YYYY-MM-DD)
        $header = fgetcsv($fh, 0, ',');
        if (!$header) {
            fclose($fh);
            throw new \RuntimeException("Empty CSV");
        }

        $map = array_flip($header);

        $batchSize = 100;
        $i = 0;

        while (($row = fgetcsv($fh, 0, ',')) !== false) {
            $sku = trim($row[$map['sku']] ?? '');
            $fullCode = trim($row[$map['location_fullcode']] ?? '');
            $qty = (int)($row[$map['quantity']] ?? 0);
            $lot = trim($row[$map['lot']] ?? '');
            $exp = trim($row[$map['expiration_date']] ?? '');

            if ($sku === '' || $fullCode === '' || $qty <= 0) {
                continue;
            }

            $product = $this->productRepo->findOneBy(['sku' => $sku]);
            if (!$product) {
                // для учебного проекта — создаём товар на лету
                $product = new Product();
                $product->setSku($sku);
                $product->setName("Импорт {$sku}");
                $this->em->persist($product);
            }

            // Ищем локацию по fullCode (+ склад если передан)
            $location = $this->findLocationByFullCode($fullCode, $warehouse?->getId());

            if (!$location) {
                // Можно либо пропускать, либо создавать
                // Для учебного проекта: пропустим
                continue;
            }

            $stock = new Stock();
            $stock->setProduct($product);
            $stock->setLocation($location);
            $stock->setQuantity($qty);

            if ($lot !== '') {
                $stock->setLotNumber($lot);
            }

            if ($exp !== '') {
                $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $exp);
                if ($dt) {
                    $stock->setExpirationDate($dt);
                }
            }

            $this->em->persist($stock);

            $i++;
            if (($i % $batchSize) === 0) {
                $this->em->flush();
                $this->em->clear(); // важно для больших файлов
            }
        }

        fclose($fh);

        $this->em->flush();
        $this->em->clear();
    }

    private function findLocationByFullCode(string $fullCode, ?int $warehouseId): ?Location
    {
        // Прямой поиск по fullCode
        // Если warehouseId задан, дополним фильтром
        if ($warehouseId) {
            return $this->locationRepo->createQueryBuilder('l')
                ->join('l.warehouse', 'w')
                ->where('l.fullCode = :fc')
                ->andWhere('w.id = :wid')
                ->setParameter('fc', $fullCode)
                ->setParameter('wid', $warehouseId)
                ->getQuery()
                ->getOneOrNullResult();
        }

        return $this->locationRepo->findOneBy(['fullCode' => $fullCode]);
    }
}
