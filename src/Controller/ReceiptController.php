<?php

namespace App\Controller;

use App\Entity\Receipt;
use App\Entity\ReceiptLine;
use App\Form\ReceiptLineType;
use App\Form\ReceiptType;
use App\Repository\ReceiptLineRepository;
use App\Repository\ReceiptRepository;
use App\Service\ReceiptService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/receipt')]
class ReceiptController extends AbstractController
{
    #[Route('/', name: 'app_receipt_index', methods: ['GET'])]
    public function index(ReceiptRepository $repo): Response
    {
        return $this->render('receipt/index.html.twig', [
            'receipts' => $repo->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_receipt_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $receipt = new Receipt();
        $receipt->setStatus(Receipt::STATUS_NEW);

        $form = $this->createForm(ReceiptType::class, $receipt);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($receipt);
            $em->flush();

            return $this->redirectToRoute('app_receipt_show', ['id' => $receipt->getId()]);
        }

        return $this->render('receipt/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_receipt_show', methods: ['GET'])]
    public function show(Receipt $receipt): Response
    {
        return $this->render('receipt/show.html.twig', [
            'receipt' => $receipt,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_receipt_edit', methods: ['GET', 'POST'])]
    public function edit(Receipt $receipt, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(ReceiptType::class, $receipt);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            return $this->redirectToRoute('app_receipt_show', ['id' => $receipt->getId()]);
        }

        return $this->render('receipt/edit.html.twig', [
            'receipt' => $receipt,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_receipt_delete', methods: ['POST'])]
    public function delete(Receipt $receipt, Request $request, EntityManagerInterface $em): RedirectResponse
    {
        if ($this->isCsrfTokenValid('delete'.$receipt->getId(), (string)$request->request->get('_token'))) {
            $em->remove($receipt);
            $em->flush();
        }

        return $this->redirectToRoute('app_receipt_index');
    }

    // ===== Линии =====

    #[Route('/{id}/lines', name: 'app_receipt_lines', methods: ['GET'])]
    public function lines(Receipt $receipt): Response
    {
        return $this->render('receipt/lines.html.twig', [
            'receipt' => $receipt,
        ]);
    }

    #[Route('/{id}/lines/add', name: 'app_receipt_line_add', methods: ['GET', 'POST'])]
    public function addLine(Receipt $receipt, Request $request, EntityManagerInterface $em): Response
    {
        if ($receipt->getStatus() === Receipt::STATUS_DONE) {
            return $this->redirectToRoute('app_receipt_show', ['id' => $receipt->getId()]);
        }

        $line = new ReceiptLine();
        $line->setReceipt($receipt);

        $form = $this->createForm(ReceiptLineType::class, $line);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $receipt->addLine($line);
            $em->persist($line);
            $em->flush();

            return $this->redirectToRoute('app_receipt_lines', ['id' => $receipt->getId()]);
        }

        return $this->render('receipt/line_form.html.twig', [
            'receipt' => $receipt,
            'form' => $form,
            'title' => 'Добавить строку',
        ]);
    }

    #[Route('/line/{id}/edit', name: 'app_receipt_line_edit', methods: ['GET', 'POST'])]
    public function editLine(ReceiptLine $line, Request $request, EntityManagerInterface $em): Response
    {
        $receipt = $line->getReceipt();
        if ($receipt->getStatus() === Receipt::STATUS_DONE) {
            return $this->redirectToRoute('app_receipt_lines', ['id' => $receipt->getId()]);
        }

        $form = $this->createForm(ReceiptLineType::class, $line);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            return $this->redirectToRoute('app_receipt_lines', ['id' => $receipt->getId()]);
        }

        return $this->render('receipt/line_form.html.twig', [
            'receipt' => $receipt,
            'form' => $form,
            'title' => 'Редактировать строку',
        ]);
    }

    #[Route('/line/{id}/delete', name: 'app_receipt_line_delete', methods: ['POST'])]
    public function deleteLine(ReceiptLine $line, Request $request, EntityManagerInterface $em): RedirectResponse
    {
        $receipt = $line->getReceipt();

        if ($this->isCsrfTokenValid('delete_line'.$line->getId(), (string)$request->request->get('_token'))) {
            $em->remove($line);
            $em->flush();
        }

        return $this->redirectToRoute('app_receipt_lines', ['id' => $receipt->getId()]);
    }

    // ===== Проведение =====

    #[Route('/{id}/apply', name: 'app_receipt_apply', methods: ['POST'])]
    public function apply(Receipt $receipt, ReceiptService $svc): RedirectResponse
    {
        $svc->apply($receipt);
        return $this->redirectToRoute('app_receipt_show', ['id' => $receipt->getId()]);
    }
}
