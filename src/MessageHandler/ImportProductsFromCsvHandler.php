<?php

namespace App\MessageHandler;

use App\Entity\Product;
use App\Message\ImportProductsFromCsvMessage;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class ImportProductsFromCsvHandler
{
    public function __construct(
        private EntityManagerInterface $em,
        private ProductRepository $products,
    ) {}

    public function __invoke(ImportProductsFromCsvMessage $msg): void
    {
        if (!is_file($msg->filePath)) {
            throw new \RuntimeException("CSV not found: {$msg->filePath}");
        }

        $fh = fopen($msg->filePath, 'r');
        if (!$fh) {
            throw new \RuntimeException("Cannot open CSV: {$msg->filePath}");
        }

        // header: sku,name,attributes_json(optional)
        $header = fgetcsv($fh, 0, ',', '"', '\\');
        if (!$header) {
            fclose($fh);
            throw new \RuntimeException('Empty CSV');
        }
        $map = array_flip($header);

        $batch = 100;
        $i = 0;

        while (($row = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
            $sku = trim((string)($row[$map['sku']] ?? ''));
            $name = trim((string)($row[$map['name']] ?? ''));
            $attrs = (string)($row[$map['attributes_json']] ?? '');

            if ($sku === '' || $name === '') {
                continue;
            }

            $p = $this->products->findOneBy(['sku' => $sku]);
            if (!$p) {
                $p = new Product();
                $p->setSku($sku);
                $this->em->persist($p);
            }

            $p->setName($name);

            if ($attrs !== '' && method_exists($p, 'setAttributes')) {
                $decoded = json_decode($attrs, true);
                if (is_array($decoded)) {
                    $p->setAttributes($decoded);
                }
            }

            $i++;
            if (($i % $batch) === 0) {
                $this->em->flush();
                $this->em->clear();
            }
        }

        fclose($fh);
        $this->em->flush();
        $this->em->clear();
    }
}   