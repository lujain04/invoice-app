<?php

namespace App\Tests\Controller;

use App\Tests\AbstractControllerTest;

class InvoiceControllerTest extends AbstractControllerTest
{
    private int $clientId;

    protected function setUp(): void
    {
        parent::setUp();
        $client = $this->createSampleClient();
        $this->clientId = $client['id'];
    }

    // ── Invoice creation ──────────────────────────────────────────────────────

    public function testCreateInvoiceReturns201WithTotals(): void
    {
        $data = $this->json('POST', '/invoices', [
            'client_id' => $this->clientId,
            'items' => [
                ['description' => 'Design', 'quantity' => 2, 'unit_price' => 100.00],
                ['description' => 'Dev',    'quantity' => 5, 'unit_price' => 80.00],
            ],
        ]);

        $this->assertSame(201, $this->statusCode());
        $this->assertEquals(600.0, $data['total']);
        $this->assertCount(2, $data['items']);
        $this->assertEquals(200.0, $data['items'][0]['subtotal']);
        $this->assertEquals(400.0, $data['items'][1]['subtotal']);
        $this->assertArrayHasKey('created_at', $data);
    }

    public function testCreateInvoiceSingleItem(): void
    {
        $data = $this->json('POST', '/invoices', [
            'client_id' => $this->clientId,
            'items' => [
                ['description' => 'Consulting', 'quantity' => 3, 'unit_price' => 250.00],
            ],
        ]);

        $this->assertSame(201, $this->statusCode());
        $this->assertEquals(750.0, $data['total']);
        $this->assertSame($this->clientId, $data['client']['id']);
    }

    public function testCreateInvoiceMissingClientIdReturns400(): void
    {
        $this->json('POST', '/invoices', [
            'items' => [['description' => 'X', 'quantity' => 1, 'unit_price' => 10]],
        ]);
        $this->assertSame(400, $this->statusCode());
    }

    public function testCreateInvoiceMissingItemsReturns400(): void
    {
        $this->json('POST', '/invoices', ['client_id' => $this->clientId]);
        $this->assertSame(400, $this->statusCode());
    }

    public function testCreateInvoiceUnknownClientReturns404(): void
    {
        $this->json('POST', '/invoices', [
            'client_id' => 9999,
            'items' => [['description' => 'X', 'quantity' => 1, 'unit_price' => 10]],
        ]);
        $this->assertSame(404, $this->statusCode());
    }

    public function testCreateInvoiceItemMissingFieldReturns400(): void
    {
        $this->json('POST', '/invoices', [
            'client_id' => $this->clientId,
            'items' => [['description' => 'X', 'quantity' => 1]],  // missing unit_price
        ]);
        $this->assertSame(400, $this->statusCode());
    }

    public function testListInvoicesReturnsCreatedInvoices(): void
    {
        $this->json('POST', '/invoices', [
            'client_id' => $this->clientId,
            'items' => [['description' => 'A', 'quantity' => 1, 'unit_price' => 50]],
        ]);
        $this->json('POST', '/invoices', [
            'client_id' => $this->clientId,
            'items' => [['description' => 'B', 'quantity' => 2, 'unit_price' => 75]],
        ]);

        $data = $this->json('GET', '/invoices');

        $this->assertSame(200, $this->statusCode());
        $this->assertCount(2, $data['data']);
    }

    // ── Bulk import ───────────────────────────────────────────────────────────

    public function testImportValidCsvCreatesInvoices(): void
    {
        $csv = $this->writeTempCsv([
            ['client_name', 'description', 'quantity', 'unit_price'],
            ['Test Client', 'Web Design',  1,          1500.00],
            ['Test Client', 'SEO',         3,           200.00],
        ]);

        $result = $this->upload('/invoices/import', $csv);

        $this->assertSame(200, $this->statusCode());
        $this->assertSame(1, $result['imported']);
        $this->assertCount(1, $result['invoices']);
        $this->assertCount(2, $result['invoices'][0]['items']);
        $this->assertSame(0, $result['failed']);
        $this->assertEmpty($result['failures']);

        $invoices = $this->json('GET', '/invoices');
        $this->assertCount(1, $invoices['data']);

        unlink($csv);
    }

    public function testImportCsvWithUnknownClientNameRecordsFailure(): void
    {
        $csv = $this->writeTempCsv([
            ['client_name',    'description', 'quantity', 'unit_price'],
            ['Test Client',    'Real',         1,          50],
            ['Nobody Here',    'Ghost',        1,         100],
        ]);

        $result = $this->upload('/invoices/import', $csv);

        $this->assertSame(1, $result['imported']);
        $this->assertSame(1, $result['failed']);
        $this->assertStringContainsString('Nobody Here', $result['failures'][0]['reason']);

        unlink($csv);
    }

    public function testImportCsvWithNonExistentClientRecordsPerRowFailure(): void
    {
        $csv = $this->writeTempCsv([
            ['client_name', 'description', 'quantity', 'unit_price'],
            ['Nobody Here', 'Ghost',        1,         100],
        ]);

        $result = $this->upload('/invoices/import', $csv);

        $this->assertSame(200, $this->statusCode());
        $this->assertSame(0, $result['imported']);
        $this->assertSame(1, $result['failed']);
        $this->assertStringContainsString('Nobody Here', $result['failures'][0]['reason']);

        unlink($csv);
    }

    public function testImportCsvWithNegativePriceRecordsFailure(): void
    {
        $csv = $this->writeTempCsv([
            ['client_name', 'description', 'quantity', 'unit_price'],
            ['Test Client', 'Bad price',    1,          -10],
        ]);

        $result = $this->upload('/invoices/import', $csv);

        $this->assertSame(0, $result['imported']);
        $this->assertSame(1, $result['failed']);
        $this->assertStringContainsString('unit_price', $result['failures'][0]['reason']);

        unlink($csv);
    }

    public function testImportCsvWithZeroQuantityRecordsFailure(): void
    {
        $csv = $this->writeTempCsv([
            ['client_name', 'description', 'quantity', 'unit_price'],
            ['Test Client', 'Bad item',     0,          100],
        ]);

        $result = $this->upload('/invoices/import', $csv);

        $this->assertSame(0, $result['imported']);
        $this->assertSame(1, $result['failed']);

        unlink($csv);
    }

    public function testImportCsvMissingFieldsRecordsFailure(): void
    {
        $csv = $this->writeTempCsv([
            ['client_name', 'description', 'quantity', 'unit_price'],
            ['Test Client', '',             1,          50],    // missing description
        ]);

        $result = $this->upload('/invoices/import', $csv);

        $this->assertSame(0, $result['imported']);
        $this->assertSame(1, $result['failed']);

        unlink($csv);
    }

    public function testImportWithNoFileReturns400(): void
    {
        $this->http->request('POST', '/invoices/import');
        $this->assertSame(400, $this->statusCode());
    }

    public function testImportUnsupportedFileTypeReturns400(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'inv_test_') . '.txt';
        file_put_contents($tmp, 'some text');
        $file = new \Symfony\Component\HttpFoundation\File\UploadedFile(
            $tmp, 'data.txt', 'text/plain', null, true
        );
        $this->http->request('POST', '/invoices/import', [], ['file' => $file]);
        $this->assertSame(400, $this->statusCode());
        unlink($tmp);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function writeTempCsv(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'inv_test_') . '.csv';
        $fh = fopen($path, 'w');
        foreach ($rows as $row) {
            fputcsv($fh, $row);
        }
        fclose($fh);
        return $path;
    }
}
