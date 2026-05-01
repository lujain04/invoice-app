<?php

namespace App\Command;

use App\Entity\Client;
use App\Repository\ClientRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:seed', description: 'Seed sample clients if the table is empty')]
class SeedCommand extends Command
{
    public function __construct(
        private readonly ClientRepository $clientRepo,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($this->clientRepo->count([]) > 0) {
            $output->writeln('Clients already exist — skipping seed.');
            return Command::SUCCESS;
        }

        $clients = [
            ['name' => 'Alice Johnson', 'email' => 'alice@example.com',  'company' => 'Johnson Consulting', 'address' => '12 Oak Avenue'],
            ['name' => 'Bob Smith',     'email' => 'bob@example.com',    'company' => 'Smith Creative',     'address' => '34 Maple Street'],
            ['name' => 'Carol White',   'email' => 'carol@example.com',  'company' => 'White Solutions',    'address' => '56 Pine Road'],
        ];

        foreach ($clients as $data) {
            $client = (new Client())
                ->setName($data['name'])
                ->setEmail($data['email'])
                ->setCompany($data['company'])
                ->setAddress($data['address']);
            $this->em->persist($client);
        }

        $this->em->flush();
        $output->writeln('Seeded ' . count($clients) . ' sample clients.');

        return Command::SUCCESS;
    }
}
