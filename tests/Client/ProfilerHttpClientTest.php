<?php

declare(strict_types=1);

namespace Biblioverse\TypesenseBundle\Tests\Client;

use Biblioverse\TypesenseBundle\Client\ClientInterface;
use Biblioverse\TypesenseBundle\Tests\KernelTestCase;
use Biblioverse\TypesenseBundle\Tests\TestKernel;
use Symfony\Component\HttpClient\DataCollector\HttpClientDataCollector;

class ProfilerHttpClientTest extends KernelTestCase
{
    public function testConfiguredHttpClientIsUsedAndTracedUnderItsName(): void
    {
        self::bootKernel(['configs' => [
            TestKernel::CONFIG_KEY => 'config/packages/biblioverse_typesense_http_client.yaml',
            'config/packages/framework_profiler.yaml',
        ]]);

        $this->get(ClientInterface::class)->getHealth()->retrieve();

        $collector = self::getContainer()->get('data_collector.http_client');
        $this->assertInstanceOf(HttpClientDataCollector::class, $collector);
        $collector->lateCollect();

        /** @var array{'typesense.client': array{traces: list<array{url: string}>}} $clients */
        $clients = $collector->getClients();
        $urls = array_column($clients['typesense.client']['traces'], 'url');
        $this->assertCount(1, $urls);
        $this->assertStringEndsWith('/health', $urls[0]);
    }

    public function testDefaultClientIsUnchangedWithoutHttpClientOption(): void
    {
        self::bootKernel();

        $this->assertFalse(self::getContainer()->has('biblioverse_typesense.psr18_client'));
    }
}
