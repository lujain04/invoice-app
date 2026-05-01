<?php

namespace App\Repository;

use App\Entity\Invoice;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class InvoiceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Invoice::class);
    }

    public function findPaginated(int $page, int $limit, ?int $clientId = null): array
    {
        $qb = $this->createQueryBuilder('i')
                   ->leftJoin('i.client', 'c')
                   ->addSelect('c')
                   ->orderBy('i.id', 'DESC');

        if ($clientId !== null) {
            $qb->where('c.id = :clientId')->setParameter('clientId', $clientId);
        }

        $countQb = $this->createQueryBuilder('i');
        if ($clientId !== null) {
            $countQb->leftJoin('i.client', 'c')
                    ->where('c.id = :clientId')
                    ->setParameter('clientId', $clientId);
        }
        $total = (int) $countQb->select('COUNT(i.id)')->getQuery()->getSingleScalarResult();

        $invoices = $qb
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return [
            'data'      => array_map(fn(Invoice $i) => $i->toArray(), $invoices),
            'total'     => $total,
            'page'      => $page,
            'page_size' => $limit,
        ];
    }
}
