<?php

namespace App\Service;

use App\Entity\Client;
use App\Repository\ClientRepository;
use Doctrine\ORM\EntityManagerInterface;

class ClientService
{
    public function __construct(
        private readonly ClientRepository $clientRepo,
        private readonly EntityManagerInterface $em,
    ) {}

    public function create(array $data): Client
    {
        if (!isset($data['name'], $data['email'], $data['company'])) {
            throw new \InvalidArgumentException('name, email and company are required');
        }

        if (!empty($this->clientRepo->findByName($data['name']))) {
            throw new \DomainException("A client named \"{$data['name']}\" already exists");
        }

        $client = (new Client())
            ->setName($data['name'])
            ->setEmail($data['email'])
            ->setCompany($data['company'])
            ->setAddress($data['address'] ?? null);

        $this->em->persist($client);
        $this->em->flush();

        return $client;
    }
}
