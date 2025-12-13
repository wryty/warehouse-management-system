<?php

namespace App\Controller;

use App\Repository\ProductRepository;
use App\Repository\StockRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/export')]
class ExportController extends AbstractController
{
    #[Route('/products.csv', name: 'app_export_products', methods: ['GET'])]
    public function products(ProductRepository $products): Response
    {
        $out = fopen('php://temp', 'r+');

        // BOM (чтобы Excel нормально понимал UTF-8)
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, ['id', 'sku', 'name', 'attributes'], ',', '"', '\\');

        foreach ($products->findBy([], ['id' => 'ASC']) as $p) {
            $attrs = $p->getAttributes();
            $attrsJson = $attrs ? json_encode($attrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';

            fputcsv($out, [
                $p->getId(),
                $p->getSku(),
                $p->getName(),
                $attrsJson,
            ], ',', '"', '\\');
        }

        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return new Response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="products.csv"',
        ]);
    }

    #[Route('/stocks.csv', name: 'app_export_stocks', methods: ['GET'])]
    public function stocks(StockRepository $stocks): Response
    {
        $rows = $stocks->createQueryBuilder('s')
            ->select('s', 'p', 'l', 'w')
            ->join('s.product', 'p')
            ->join('s.location', 'l')
            ->join('l.warehouse', 'w')
            ->orderBy('w.id', 'ASC')
            ->addOrderBy('l.fullCode', 'ASC')
            ->addOrderBy('p.sku', 'ASC')
            ->getQuery()
            ->getResult();

        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, [
            'stock_id', 'warehouse', 'location', 'sku',
            'qty', 'reserved_qty', 'lot', 'expiration_date'
        ], ',', '"', '\\');

        foreach ($rows as $s) {
            $exp = $s->getExpirationDate() ? $s->getExpirationDate()->format('Y-m-d') : '';
            $reserved = method_exists($s, 'getReservedQuantity') ? $s->getReservedQuantity() : 0;
            $lot = method_exists($s, 'getLotNumber') ? ($s->getLotNumber() ?? '') : '';

            fputcsv($out, [
                $s->getId(),
                $s->getLocation()->getWarehouse()->getName(),
                $s->getLocation()->getFullCode(),
                $s->getProduct()->getSku(),
                $s->getQuantity(),
                $reserved,
                $lot,
                $exp,
            ], ',', '"', '\\');
        }

        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return new Response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="stocks.csv"',
        ]);
    }
}