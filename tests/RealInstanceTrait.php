<?php

namespace Biblioverse\TypesenseBundle\Tests;

use Biblioverse\TypesenseBundle\Client\ClientInterface;
use Biblioverse\TypesenseBundle\Client\ClientSingletonFactory;
use Http\Discovery\Psr18ClientDiscovery;
use Typesense\Exceptions\ConfigError;
use Typesense\Exceptions\ObjectNotFound;

trait RealInstanceTrait
{
    /**
     * @throws ConfigError
     */
    protected function getClient(): ?ClientInterface
    {
        $httpClient = (new Psr18ClientDiscovery())->find();

        /** @var string|null $url */
        $url = $_ENV['TYPESENSE_URL'] ?? null;
        /** @var string|null $apiKey */
        $apiKey = $_ENV['TYPESENSE_API_KEY'] ?? null;

        if ($url === null || $apiKey === null) {
            return null;
        }

        $clientSingletonFactory = new ClientSingletonFactory($url, $apiKey, $httpClient);

        return $clientSingletonFactory->__invoke();
    }

    protected function getClientOrSkip(): ClientInterface
    {
        $client = $this->getClient();
        if (!$client instanceof ClientInterface) {
            $this->markTestSkipped('env TYPESENSE_URL or TYPESENSE_API_KEY not provided');
        }

        return $client;
    }

    protected function deleteCollectionIfExists(ClientInterface $client, string $name): void
    {
        try {
            $client->getCollection($name)->delete();
        } catch (ObjectNotFound) {
        }
    }
}
