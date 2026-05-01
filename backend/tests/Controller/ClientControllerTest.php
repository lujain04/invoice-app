<?php

namespace App\Tests\Controller;

use App\Tests\AbstractControllerTest;

class ClientControllerTest extends AbstractControllerTest
{
    public function testCreateClientReturns201WithCorrectFields(): void
    {
        $data = $this->json('POST', '/clients', [
            'name'    => 'Alice Smith',
            'email'   => 'alice@example.com',
            'company' => 'Acme',
            'address' => '123 Main St',
        ]);

        $this->assertSame(201, $this->statusCode());
        $this->assertSame('Alice Smith', $data['name']);
        $this->assertSame('alice@example.com', $data['email']);
        $this->assertSame('Acme', $data['company']);
        $this->assertSame('123 Main St', $data['address']);
        $this->assertArrayHasKey('id', $data);
    }

    public function testCreateClientWithoutAddressIsAllowed(): void
    {
        $this->json('POST', '/clients', [
            'name' => 'Bob', 'email' => 'bob@x.com', 'company' => 'X',
        ]);

        $this->assertSame(201, $this->statusCode());
    }

    public function testCreateClientWithDuplicateNameReturns409(): void
    {
        $this->json('POST', '/clients', [
            'name' => 'Alice Smith', 'email' => 'alice@x.com', 'company' => 'Acme',
        ]);
        $this->assertSame(201, $this->statusCode());

        $data = $this->json('POST', '/clients', [
            'name' => 'Alice Smith', 'email' => 'alice2@x.com', 'company' => 'Other',
        ]);
        $this->assertSame(409, $this->statusCode());
        $this->assertStringContainsString('Alice Smith', $data['error']);
    }

    public function testCreateClientDuplicateNameIsCaseInsensitive(): void
    {
        $this->json('POST', '/clients', [
            'name' => 'Alice Smith', 'email' => 'alice@x.com', 'company' => 'Acme',
        ]);

        $data = $this->json('POST', '/clients', [
            'name' => 'alice smith', 'email' => 'alice2@x.com', 'company' => 'Other',
        ]);
        $this->assertSame(409, $this->statusCode());
    }

    public function testCreateClientMissingNameReturns400(): void
    {
        $this->json('POST', '/clients', [
            'email' => 'x@x.com', 'company' => 'Y',
        ]);

        $this->assertSame(400, $this->statusCode());
    }

    public function testCreateClientMissingEmailReturns400(): void
    {
        $this->json('POST', '/clients', [
            'name' => 'Bob', 'company' => 'Y',
        ]);

        $this->assertSame(400, $this->statusCode());
    }

    public function testCreateClientMissingCompanyReturns400(): void
    {
        $this->json('POST', '/clients', [
            'name' => 'Bob', 'email' => 'bob@x.com',
        ]);

        $this->assertSame(400, $this->statusCode());
    }

    public function testListClientsReturnsPagedResponse(): void
    {
        $this->createSampleClient(['name' => 'Alice', 'email' => 'alice@x.com']);
        $this->createSampleClient(['name' => 'Bob',   'email' => 'bob@x.com']);

        $data = $this->json('GET', '/clients');

        $this->assertSame(200, $this->statusCode());
        $this->assertCount(2, $data['data']);
        $this->assertSame(2, $data['total']);
    }

    public function testSearchByNameFiltersResults(): void
    {
        $this->createSampleClient(['name' => 'Alice Johnson', 'email' => 'alice@x.com']);
        $this->createSampleClient(['name' => 'Bob Smith',     'email' => 'bob@x.com']);

        $data = $this->json('GET', '/clients?name=alice');

        $this->assertCount(1, $data['data']);
        $this->assertSame('Alice Johnson', $data['data'][0]['name']);
    }

    public function testSearchByCompanyFiltersResults(): void
    {
        $this->createSampleClient(['company' => 'Acme Corp',  'email' => 'a@acme.com']);
        $this->createSampleClient(['company' => 'Globex Inc', 'name' => 'Bob', 'email' => 'b@globex.com']);

        $data = $this->json('GET', '/clients?company=globex');

        $this->assertCount(1, $data['data']);
        $this->assertSame('Globex Inc', $data['data'][0]['company']);
    }

    public function testListClientsReturnsEmptyDataWhenNone(): void
    {
        $data = $this->json('GET', '/clients');

        $this->assertSame(200, $this->statusCode());
        $this->assertSame([], $data['data']);
        $this->assertSame(0, $data['total']);
    }
}
