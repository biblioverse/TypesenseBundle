<?php

declare(strict_types=1);

namespace Biblioverse\TypesenseBundle\Tests\Search;

use Biblioverse\TypesenseBundle\Client\ClientInterface;
use Biblioverse\TypesenseBundle\CollectionAlias\CollectionAlias;
use Biblioverse\TypesenseBundle\Exception\SearchException;
use Biblioverse\TypesenseBundle\Query\MultiSearchQuery;
use Biblioverse\TypesenseBundle\Query\SearchQuery;
use Biblioverse\TypesenseBundle\Search\Search;
use Biblioverse\TypesenseBundle\Tests\RealInstanceTrait;
use PHPUnit\Framework\TestCase;
use Typesense\Exceptions\ObjectNotFound;

class MultiSearchTypesenseTest extends TestCase
{
    use RealInstanceTrait;

    private const string PIES = 'test_multisearch_pies';
    private const string DRINKS = 'test_multisearch_drinks';
    private const string ALIASED = 'test_multisearch_aliased';

    private ClientInterface $client;

    protected function setUp(): void
    {
        $this->client = $this->getClientOrSkip();
        $this->deleteCollections();
        $this->createCollection(self::PIES, [['id' => '1', 'title' => 'apple pie'], ['id' => '2', 'title' => 'cherry pie']]);
        $this->createCollection(self::DRINKS, [['id' => '1', 'title' => 'apple juice']]);
    }

    protected function tearDown(): void
    {
        if (isset($this->client)) {
            $this->deleteCollections();
        }
    }

    public function testMultiSearchReturnsOneResultPerQuery(): void
    {
        $results = (new Search($this->client))->multiSearchRaw($this->appleQueries());

        $this->assertCount(2, $results);
        $this->assertSame(1, $results[0]->getFound());
        $this->assertSame('apple pie', $results[0]->getHits()[0]['document']['title']);
        $this->assertSame(1, $results[1]->getFound());
        $this->assertSame('apple juice', $results[1]->getHits()[0]['document']['title']);
    }

    public function testUnionMergesTheHitsOfAllQueries(): void
    {
        $searchResults = (new Search($this->client))->unionRaw($this->appleQueries()->perPage(1));

        $this->assertSame(2, $searchResults->getFound());
        $this->assertCount(1, $searchResults->getHits());
        $this->assertContains($searchResults->getHits()[0]['collection'] ?? null, [self::PIES, self::DRINKS]);
        $this->assertCount(2, $searchResults->getUnionRequestParameters() ?? []);
        $this->assertSame(1, $searchResults->getPerPage());
        $this->assertSame(2, $searchResults->getTotalPage());
    }

    public function testUnionOnAMissingCollectionThrows(): void
    {
        $this->expectException(SearchException::class);
        $this->expectExceptionCode(404);

        (new Search($this->client))->unionRaw(MultiSearchQuery::create()->add((new SearchQuery(q: 'apple', queryBy: 'title'))->withCollection('test_multisearch_missing')));
    }

    public function testUnionHitsOfAnAliasPointToTheRealCollection(): void
    {
        $collectionAlias = new CollectionAlias($this->client);
        $realName = $collectionAlias->getName(self::ALIASED);
        $this->createCollection($realName, [['id' => '1', 'title' => 'apple tart']]);
        $collectionAlias->switch(self::ALIASED, $realName);

        $searchResults = (new Search($this->client))->unionRaw(
            MultiSearchQuery::create()->add((new SearchQuery(q: 'apple', queryBy: 'title'))->withCollection(self::ALIASED)),
        );

        $collection = $searchResults->getHits()[0]['collection'] ?? '';
        $this->assertSame($realName, $collection);
        $this->assertSame(self::ALIASED, $collectionAlias->revertName($collection));
    }

    private function appleQueries(): MultiSearchQuery
    {
        return MultiSearchQuery::create()
            ->add((new SearchQuery(q: 'apple', queryBy: 'title'))->withCollection(self::PIES))
            ->add((new SearchQuery(q: 'apple', queryBy: 'title'))->withCollection(self::DRINKS));
    }

    /**
     * @param list<array{id: string, title: string}> $documents
     */
    private function createCollection(string $name, array $documents): void
    {
        $this->client->getCollections()->create(['name' => $name, 'fields' => [['name' => 'title', 'type' => 'string']]]);
        $this->client->getCollection($name)->documents->import($documents);
    }

    private function deleteCollections(): void
    {
        $this->deleteCollectionIfExists($this->client, self::PIES);
        $this->deleteCollectionIfExists($this->client, self::DRINKS);
        try {
            $this->client->getAliases()[self::ALIASED]->delete();
        } catch (ObjectNotFound) {
        }
        foreach ($this->client->getCollections()->retrieve() as $collection) {
            if (is_array($collection) && is_string($collection['name'] ?? null) && str_starts_with($collection['name'], self::ALIASED.'-')) {
                $this->deleteCollectionIfExists($this->client, $collection['name']);
            }
        }
    }
}
