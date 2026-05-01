<?php

namespace App\Repository;

use App\Entity\Client;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ClientRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Client::class);
    }

    public function findByName(string $name): array
    {
        return $this->createQueryBuilder('c')
            ->where('LOWER(c.name) = :name')
            ->setParameter('name', strtolower($name))
            ->getQuery()
            ->getResult();
    }

    public function search(?string $name, ?string $company, int $page = 1, int $limit = 10): array
    {
        $qb = $this->createQueryBuilder('c');

        if ($name) {
            $qb->andWhere('LOWER(c.name) LIKE :name')
               ->setParameter('name', '%' . strtolower($name) . '%');
        }
        if ($company) {
            $qb->andWhere('LOWER(c.company) LIKE :company')
               ->setParameter('company', '%' . strtolower($company) . '%');
        }

        $qb->orderBy('c.name', 'ASC');

        $total = (int) (clone $qb)->select('COUNT(c.id)')->getQuery()->getSingleScalarResult();

        $data = $qb
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();

        return [
            'data'      => $data,
            'total'     => $total,
            'page'      => $page,
            'page_size' => $limit,
        ];
    }
}
