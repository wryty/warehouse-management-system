<?php

namespace App\Controller;

use App\Message\ImportProductsFromCsvMessage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;

class ImportProductsController extends AbstractController
{
    #[Route('/import/products', name: 'app_import_products', methods: ['GET','POST'])]
    public function import(Request $request, MessageBusInterface $bus): Response
    {
        if ($request->isMethod('POST')) {
            $file = $request->files->get('file');
            if (!$file) {
                return new Response('Файл не загружен', 400);
            }

            $targetDir = $this->getParameter('kernel.project_dir') . '/var/import';
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }

            $path = $targetDir . '/' . uniqid('products_', true) . '.csv';
            $file->move($targetDir, basename($path));

            $bus->dispatch(new ImportProductsFromCsvMessage($path));

            return new Response("Импорт товаров поставлен в очередь: " . basename($path));
        }

        return $this->render('import/products.html.twig');
    }
}