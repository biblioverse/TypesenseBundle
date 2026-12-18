<?php

namespace Biblioverse\TypesenseBundle\Client;

use Typesense\Aliases;
use Typesense\Analytics;
use Typesense\Client;
use Typesense\Collection;
use Typesense\Collections;
use Typesense\CurationSets;
use Typesense\Debug;
use Typesense\Health;
use Typesense\Keys;
use Typesense\Metrics;
use Typesense\MultiSearch;
use Typesense\Operations;
use Typesense\Presets;
use Typesense\SynonymSets;

class ClientAdapter implements ClientInterface
{
    public function __construct(
        private readonly Client $client,
    ) {
    }

    public function __call(mixed $name, mixed $arguments): mixed
    {
        return $this->client->$name(...$arguments);
    }

    public function getCollections(): Collections
    {
        return $this->client->getCollections();
    }

    public function getAliases(): Aliases
    {
        return $this->client->getAliases();
    }

    public function getKeys(): Keys
    {
        return $this->client->getKeys();
    }

    public function getDebug(): Debug
    {
        return $this->client->getDebug();
    }

    public function getMetrics(): Metrics
    {
        return $this->client->getMetrics();
    }

    public function getHealth(): Health
    {
        return $this->client->getHealth();
    }

    public function getOperations(): Operations
    {
        return $this->client->getOperations();
    }

    public function getMultiSearch(): MultiSearch
    {
        return $this->client->getMultiSearch();
    }

    public function getPresets(): Presets
    {
        return $this->client->getPresets();
    }

    public function getAnalytics(): Analytics
    {
        return $this->client->getAnalytics();
    }

    public function getSynonymSets(): SynonymSets
    {
        $this->assertClientSupports('getSynonymSets');

        return $this->client->getSynonymSets();
    }

    public function getCurationSets(): CurationSets
    {
        $this->assertClientSupports('getCurationSets');

        return $this->client->getCurationSets();
    }

    private function assertClientSupports(string $method): void
    {
        if (!method_exists($this->client, $method)) {
            throw new \LogicException(sprintf('%s() requires typesense/typesense-php 6 or later.', $method));
        }
    }

    public function getCollection(string $name): Collection
    {
        return $this->client->getCollections()[$name];
    }
}
