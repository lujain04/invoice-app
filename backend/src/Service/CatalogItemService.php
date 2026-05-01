<?php

namespace App\Service;

use App\Entity\CatalogItem;
use App\Repository\CatalogItemRepository;
use Doctrine\ORM\EntityManagerInterface;

class CatalogItemService
{
    public function __construct(
        private readonly CatalogItemRepository $repo,
        private readonly EntityManagerInterface $em,
    ) {}

    public function create(array $data): CatalogItem
    {
        if (empty($data['name']) || !isset($data['unit_price'])) {
            throw new \InvalidArgumentException('name and unit_price are required');
        }

        if (!is_numeric($data['unit_price']) || (float) $data['unit_price'] < 0) {
            throw new \InvalidArgumentException('unit_price must be a non-negative number');
        }

        $item = (new CatalogItem())
            ->setName($data['name'])
            ->setUnitPrice((float) $data['unit_price']);

        $this->em->persist($item);
        $this->em->flush();

        return $item;
    }

    public function delete(int $id): void
    {
        $item = $this->repo->find($id);

        if (!$item) {
            throw new \RuntimeException('Item not found', 404);
        }

        $this->em->remove($item);
        $this->em->flush();
    }
}
