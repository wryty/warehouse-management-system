<?php

namespace App\Controller;

use App\Message\ImportStockFromCsvMessage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;

class ImportController extends AbstractController
{
    #[Route('/import/stocks', name: 'app_import_stocks', methods: ['GET','POST'])]
    public function importStocks(Request $request, MessageBusInterface $bus): Response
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

            $path = $targetDir . '/' . uniqid('stocks_', true) . '.csv';
            $file->move($targetDir, basename($path));

            $bus->dispatch(new ImportStockFromCsvMessage($path, null));

            return new Response("Импорт поставлен в очередь: " . basename($path));
        }

        return $this->render('import/stocks.html.twig');
    }
}
