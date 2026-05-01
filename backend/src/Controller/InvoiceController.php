<?php

namespace App\Controller;

use App\Repository\InvoiceRepository;
use App\Service\InvoiceService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/invoices')]
class InvoiceController extends AbstractController
{
    #[Route('', methods: ['GET'])]
    public function list(Request $request, InvoiceRepository $repo): JsonResponse
    {
        $page     = max(1, (int) $request->query->get('page', 1));
        $pageSize = max(1, min(100, (int) $request->query->get('page_size', 10)));
        $clientId = $request->query->get('client_id') ? (int) $request->query->get('client_id') : null;

        return $this->json($repo->findPaginated($page, $pageSize, $clientId));
    }

    #[Route('/{id}', methods: ['GET'])]
    public function show(int $id, InvoiceRepository $repo): JsonResponse
    {
        $invoice = $repo->find($id);
        if (!$invoice) {
            return $this->json(['error' => 'Invoice not found'], 404);
        }
        return $this->json($invoice->toArray());
    }

    #[Route('', methods: ['POST'])]
    public function create(Request $request, InvoiceService $service): JsonResponse
    {
        try {
            $invoice = $service->create(json_decode($request->getContent(), true) ?? []);
            return $this->json($invoice->toArray(), 201);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        } catch (\RuntimeException $e) {
            return $this->json(['error' => $e->getMessage()], $e->getCode() ?: 500);
        }
    }

    #[Route('/import', methods: ['POST'])]
    public function import(Request $request, InvoiceService $service): JsonResponse
    {
        $file = $request->files->get('file');
        if (!$file) {
            return $this->json(['error' => 'No file uploaded'], 400);
        }

        try {
            return $this->json($service->importFile($file));
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        } catch (\RuntimeException $e) {
            return $this->json(['error' => $e->getMessage()], 500);
        }
    }
}
