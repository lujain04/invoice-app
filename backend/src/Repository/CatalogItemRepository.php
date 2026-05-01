<?php

namespace App\Repository;

use App\Entity\CatalogItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class CatalogItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CatalogItem::class);
    }

    public function findPaginated(int $page, int $limit): array
    {
        $qb = $this->createQueryBuilder('i')->orderBy('i.name', 'ASC');

        $total = (int) (clone $qb)->select('COUNT(i.id)')->getQuery()->getSingleScalarResult();

        $items = $qb
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return [
            'data'      => array_map(fn(CatalogItem $i) => $i->toArray(), $items),
            'total'     => $total,
            'page'      => $page,
            'page_size' => $limit,
        ];
    }
}
