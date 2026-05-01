<?php

namespace App\Controller;

use App\Repository\CatalogItemRepository;
use App\Service\CatalogItemService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/items')]
class ItemController extends AbstractController
{
    #[Route('', methods: ['GET'])]
    public function list(Request $request, CatalogItemRepository $repo): JsonResponse
    {
        $page     = max(1, (int) $request->query->get('page', 1));
        $pageSize = max(1, min(100, (int) $request->query->get('page_size', 10)));

        return $this->json($repo->findPaginated($page, $pageSize));
    }

    #[Route('', methods: ['POST'])]
    public function create(Request $request, CatalogItemService $service): JsonResponse
    {
        try {
            $item = $service->create(json_decode($request->getContent(), true) ?? []);
            return $this->json($item->toArray(), 201);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    #[Route('/{id}', methods: ['DELETE'])]
    public function delete(int $id, CatalogItemService $service): JsonResponse
    {
        try {
            $service->delete($id);
            return $this->json(null, 204);
        } catch (\RuntimeException $e) {
            return $this->json(['error' => $e->getMessage()], $e->getCode() ?: 500);
        }
    }
}
