<?php

namespace App\Controller;

use App\Repository\ProductRepository;
use App\Service\StockCacheService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CacheController extends AbstractController
{
    #[Route('/cache/sku', name: 'app_cache_sku', methods: ['GET'])]
    public function sku(Request $request, StockCacheService $cache, ProductRepository $products): Response
    {
        $sku = trim((string)$request->query->get('sku', ''));

        $value = null;
        if ($sku !== '') {
            $value = $cache->getAvailableBySku($sku);
        }

        // для удобства выпадающий список
        $all = $products->findAll();

        return $this->render('cache/sku.html.twig', [
            'sku' => $sku,
            'value' => $value,
            'products' => $all,
        ]);
    }
}
