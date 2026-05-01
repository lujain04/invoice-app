<?php

namespace App\Service;

use App\Entity\Invoice;
use App\Entity\InvoiceItem;
use App\Repository\ClientRepository;
use Doctrine\ORM\EntityManagerInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class InvoiceService
{
    public function __construct(
        private readonly ClientRepository $clientRepo,
        private readonly EntityManagerInterface $em,
    ) {}

    public function create(array $data): Invoice
    {
        if (!isset($data['client_id'], $data['items']) || !is_array($data['items'])) {
            throw new \InvalidArgumentException('client_id and items[] are required');
        }

        $client = $this->clientRepo->find($data['client_id']);
        if (!$client) {
            throw new \RuntimeException('Client not found', 404);
        }

        $invoice = (new Invoice())->setClient($client);

        foreach ($data['items'] as $itemData) {
            if (!isset($itemData['description'], $itemData['quantity'], $itemData['unit_price'])) {
                throw new \InvalidArgumentException('Each item needs description, quantity, unit_price');
            }
            $item = (new InvoiceItem())
                ->setDescription($itemData['description'])
                ->setQuantity((float) $itemData['quantity'])
                ->setUnitPrice((float) $itemData['unit_price']);
            $item->computeSubtotal();
            $invoice->addItem($item);
        }

        $invoice->recalculateTotal();

        $conn = $this->em->getConnection();
        $conn->beginTransaction();
        try {
            $this->em->persist($invoice);
            $this->em->flush();
            $conn->commit();
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw new \RuntimeException('Failed to save invoice', 500, $e);
        }

        return $invoice;
    }

    public function importFile(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());

        if ($ext === 'csv') {
            $rows = $this->parseCsv($file->getPathname());
        } elseif (in_array($ext, ['xlsx', 'xls', 'ods'])) {
            $rows = $this->parseSpreadsheet($file->getPathname());
        } else {
            throw new \InvalidArgumentException('Unsupported file type. Use CSV or Excel.');
        }

        if (empty($rows)) {
            throw new \InvalidArgumentException('File is empty');
        }

        $failures    = [];
        $groups      = [];
        $clientCache = [];

        foreach ($rows as $index => $row) {
            $rowNum      = $index + 2;
            $clientName  = trim($row['client_name'] ?? '');
            $description = trim($row['description'] ?? '');
            $quantity    = $row['quantity'] ?? null;
            $unitPrice   = $row['unit_price'] ?? null;

            if ($clientName === '') {
                $failures[] = ['row' => $rowNum, 'reason' => 'client_name is missing'];
                continue;
            }

            $cacheKey = strtolower($clientName);

            if (!array_key_exists($cacheKey, $clientCache)) {
                $matches = $this->clientRepo->findByName($clientName);
                $clientCache[$cacheKey] = match (count($matches)) {
                    1       => $matches[0],
                    0       => "client \"{$clientName}\" not found",
                    default => "multiple clients found with name \"{$clientName}\"; ensure names are unique",
                };
            }

            if (is_string($clientCache[$cacheKey])) {
                $failures[] = ['row' => $rowNum, 'reason' => $clientCache[$cacheKey]];
                continue;
            }

            if (!$description || $quantity === null || $unitPrice === null) {
                $failures[] = ['row' => $rowNum, 'reason' => 'Missing required fields (description, quantity, unit_price)'];
                continue;
            }

            if (!is_numeric($quantity) || (float) $quantity <= 0) {
                $failures[] = ['row' => $rowNum, 'reason' => 'quantity must be a positive number'];
                continue;
            }

            if (!is_numeric($unitPrice) || (float) $unitPrice < 0) {
                $failures[] = ['row' => $rowNum, 'reason' => 'unit_price must be a non-negative number'];
                continue;
            }

            $groups[$cacheKey][] = [
                'description' => $description,
                'quantity'    => (float) $quantity,
                'unit_price'  => (float) $unitPrice,
            ];
        }

        if (empty($groups)) {
            return ['imported' => 0, 'invoices' => [], 'failed' => count($failures), 'failures' => $failures];
        }

        $created = [];

        $conn = $this->em->getConnection();
        $conn->beginTransaction();
        try {
            foreach ($groups as $cacheKey => $items) {
                $invoice = (new Invoice())->setClient($clientCache[$cacheKey]);
                foreach ($items as $itemData) {
                    $item = (new InvoiceItem())
                        ->setDescription($itemData['description'])
                        ->setQuantity($itemData['quantity'])
                        ->setUnitPrice($itemData['unit_price']);
                    $item->computeSubtotal();
                    $invoice->addItem($item);
                }
                $invoice->recalculateTotal();
                $this->em->persist($invoice);
                $created[] = $invoice;
            }
            $this->em->flush();
            $conn->commit();
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw new \RuntimeException('Failed to save invoices', 500, $e);
        }

        return [
            'imported' => count($created),
            'invoices' => array_map(fn(Invoice $i) => $i->toArray(), $created),
            'failed'   => count($failures),
            'failures' => $failures,
        ];
    }

    private function parseCsv(string $path): array
    {
        $rows   = [];
        $handle = fopen($path, 'r');
        $headers = array_map('trim', fgetcsv($handle));

        while (($line = fgetcsv($handle)) !== false) {
            $rows[] = array_combine($headers, array_map('trim', $line));
        }

        fclose($handle);
        return $rows;
    }

    private function parseSpreadsheet(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $data  = $sheet->toArray(null, true, true, false);

        $headers = array_map('trim', array_shift($data));
        $rows    = [];

        foreach ($data as $line) {
            if (array_filter($line, fn($v) => $v !== null && $v !== '')) {
                $rows[] = array_combine($headers, array_map('trim', array_map('strval', $line)));
            }
        }

        return $rows;
    }
}
