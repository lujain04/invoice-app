<?php

namespace App\Tests;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class AbstractControllerTest extends WebTestCase
{
    protected KernelBrowser $http;

    protected function setUp(): void
    {
        $this->http = static::createClient();

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get('doctrine.orm.entity_manager');
        $tool = new SchemaTool($em);
        $meta = $em->getMetadataFactory()->getAllMetadata();
        $tool->dropSchema($meta);
        $tool->createSchema($meta);
    }

    protected function json(string $method, string $uri, array $body = []): array
    {
        $this->http->request(
            $method, $uri, [], [],
            ['CONTENT_TYPE' => 'application/json'],
            $body ? json_encode($body) : null
        );
        return json_decode($this->http->getResponse()->getContent(), true) ?? [];
    }

    protected function upload(string $uri, string $filePath, string $mimeType = 'text/csv'): array
    {
        $file = new \Symfony\Component\HttpFoundation\File\UploadedFile(
            $filePath, basename($filePath), $mimeType, null, true
        );
        $this->http->request('POST', $uri, [], ['file' => $file]);
        return json_decode($this->http->getResponse()->getContent(), true) ?? [];
    }

    protected function statusCode(): int
    {
        return $this->http->getResponse()->getStatusCode();
    }

    protected function createSampleClient(array $data = []): array
    {
        return $this->json('POST', '/clients', array_merge([
            'name'    => 'Test Client',
            'email'   => 'test@example.com',
            'company' => 'Test Corp',
            'address' => '1 Test St',
        ], $data));
    }
}
