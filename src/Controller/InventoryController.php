<?php

namespace App\Controller;

use App\Entity\Inventory;
use App\Form\InventoryType;
use App\Service\InventoryService;
use App\Form\InventoryLineType;
use Symfony\Component\HttpFoundation\RedirectResponse;
use App\Repository\InventoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\InventoryApplyService;


#[Route('/inventory')]
class InventoryController extends AbstractController
{
    #[Route('/', name: 'app_inventory_index', methods: ['GET'])]
    public function index(InventoryRepository $repo): Response
    {
        return $this->render('inventory/index.html.twig', [
            'inventories' => $repo->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_inventory_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $inventory = new Inventory();
        $form = $this->createForm(InventoryType::class, $inventory);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($inventory);
            $em->flush();

            return $this->redirectToRoute('app_inventory_show', ['id' => $inventory->getId()]);
        }

        return $this->render('inventory/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_inventory_show', methods: ['GET'])]
    public function show(Inventory $inventory): Response
    {
        return $this->render('inventory/show.html.twig', [
            'inventory' => $inventory,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_inventory_edit', methods: ['GET', 'POST'])]
    public function edit(Inventory $inventory, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(InventoryType::class, $inventory);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            return $this->redirectToRoute('app_inventory_show', ['id' => $inventory->getId()]);
        }

        return $this->render('inventory/edit.html.twig', [
            'inventory' => $inventory,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_inventory_delete', methods: ['POST'])]
    public function delete(Inventory $inventory, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$inventory->getId(), (string)$request->request->get('_token'))) {
            $em->remove($inventory);
            $em->flush();
        }

        return $this->redirectToRoute('app_inventory_index');
    }

    #[Route('/{id}/generate-lines', name: 'app_inventory_generate_lines', methods: ['POST'])]
    public function generateLines(Inventory $inventory, InventoryService $svc): RedirectResponse
    {
        $svc->generateLines($inventory);
        return $this->redirectToRoute('app_inventory_show', ['id' => $inventory->getId()]);
    }


    #[Route('/{id}/count', name: 'app_inventory_count', methods: ['GET', 'POST'])]
    public function count(Inventory $inventory, Request $request, EntityManagerInterface $em): Response
    {
        if ($request->isMethod('POST')) {
            $data = $request->request->all('counted'); // counted[lineId] => value

            foreach ($inventory->getLines() as $line) {
                $key = (string)$line->getId();
                if (array_key_exists($key, $data)) {
                    $val = $data[$key];
                    $line->setCountedQty($val === '' ? null : max(0, (int)$val));
                }
            }

            $em->flush();
            return $this->redirectToRoute('app_inventory_show', ['id' => $inventory->getId()]);
        }

        return $this->render('inventory/count.html.twig', [
            'inventory' => $inventory,
        ]);
    }

    #[Route('/{id}/apply', name: 'app_inventory_apply', methods: ['POST'])]
    public function apply(Inventory $inventory, InventoryApplyService $svc): RedirectResponse
    {
        $svc->apply($inventory);
        return $this->redirectToRoute('app_inventory_show', ['id' => $inventory->getId()]);
    }


}
