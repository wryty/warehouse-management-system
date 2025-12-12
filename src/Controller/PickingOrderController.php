<?php

namespace App\Controller;

use App\Entity\PickingOrder;
use App\Form\PickingOrderType;
use App\Repository\PickingOrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\PickingOrderItem;
use App\Service\PickingOrderWorkflowService;
use Symfony\Component\HttpFoundation\RedirectResponse;
use App\Repository\StockMovementRepository;

#[Route('/picking-order')]
class PickingOrderController extends AbstractController
{
    #[Route('/', name: 'app_picking_order_index', methods: ['GET'])]
    public function index(PickingOrderRepository $repo): Response
    {
        return $this->render('picking_order/index.html.twig', [
            'orders' => $repo->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_picking_order_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $order = new PickingOrder();
        $order->addItem(new PickingOrderItem());
        $form = $this->createForm(PickingOrderType::class, $order);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($order);
            $em->flush();

            return $this->redirectToRoute('app_picking_order_index');
        }

        return $this->render('picking_order/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_picking_order_show', methods: ['GET'])]
    public function show(PickingOrder $order): Response
    {
        return $this->render('picking_order/show.html.twig', [
            'order' => $order,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_picking_order_edit', methods: ['GET', 'POST'])]
    public function edit(PickingOrder $order, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(PickingOrderType::class, $order);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            return $this->redirectToRoute('app_picking_order_index');
        }

        return $this->render('picking_order/edit.html.twig', [
            'order' => $order,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_picking_order_delete', methods: ['POST'])]
    public function delete(PickingOrder $order, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$order->getId(), (string)$request->request->get('_token'))) {
            $em->remove($order);
            $em->flush();
        }

        return $this->redirectToRoute('app_picking_order_index');
    }


    #[Route('/{id}/reserve', name: 'app_picking_order_reserve', methods: ['POST'])]
    public function reserve(PickingOrder $order, Request $request, PickingOrderWorkflowService $svc): RedirectResponse
    {
        $strategy = (string) $request->request->get('strategy', 'FIFO');
        $svc->reserve($order, $strategy);
        return $this->redirectToRoute('app_picking_order_show', ['id' => $order->getId()]);
    }

    #[Route('/{id}/complete', name: 'app_picking_order_complete', methods: ['POST'])]
    public function complete(PickingOrder $order, Request $request, PickingOrderWorkflowService $svc): RedirectResponse
    {
        $strategy = (string) $request->request->get('strategy', 'FIFO');
        $svc->complete($order, $strategy);
        return $this->redirectToRoute('app_picking_order_show', ['id' => $order->getId()]);
    }

    #[Route('/{id}/cancel', name: 'app_picking_order_cancel', methods: ['POST'])]
    public function cancel(PickingOrder $order, PickingOrderWorkflowService $svc): RedirectResponse
    {
        $svc->cancel($order);
        return $this->redirectToRoute('app_picking_order_show', ['id' => $order->getId()]);
    }

    #[Route('/{id}/route', name: 'app_picking_order_route', methods: ['GET'])]
    public function route(PickingOrder $order, StockMovementRepository $repo): Response
    {
        $route = $repo->getReserveRouteForOrder($order->getId());

        return $this->render('picking_order/route.html.twig', [
            'order' => $order,
            'route' => $route,
        ]);
    }
}
