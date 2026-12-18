<?php

declare(strict_types=1);

namespace Biblioverse\TypesenseBundle\Tests\Query;

use Biblioverse\TypesenseBundle\Client\ClientInterface;
use Biblioverse\TypesenseBundle\Query\SearchQuery;
use Biblioverse\TypesenseBundle\Tests\RealInstanceTrait;
use PHPUnit\Framework\TestCase;
use Typesense\Collection;
use Typesense\Exceptions\ObjectNotFound;

class SearchQueryTypesenseTest extends TestCase
{
    use RealInstanceTrait;

    private const string COLLECTION = 'test_search_query';

    private ClientInterface $client;

    private Collection $collection;

    protected function setUp(): void
    {
        $this->client = $this->getClientOrSkip();
        $this->deleteCollectionIfExists($this->client, self::COLLECTION);
        $this->client->getCollections()->create([
            'name' => self::COLLECTION,
            'fields' => [['name' => 'title', 'type' => 'string']],
        ]);
        $this->collection = $this->client->getCollection(self::COLLECTION);
    }

    protected function tearDown(): void
    {
        if (isset($this->client)) {
            $this->deleteCollectionIfExists($this->client, self::COLLECTION);
        }
    }

    public function testValidateFieldNamesIsAppliedByTypesense(): void
    {
        try {
            $this->collection->documents->search((new SearchQuery(q: 'foo', queryBy: 'unknown_field'))->toArray());
            $this->fail('Typesense should reject an unknown query_by field');
        } catch (ObjectNotFound) {
        }

        $result = $this->collection->documents->search((new SearchQuery(q: 'foo', queryBy: 'unknown_field', validateFieldNames: false))->toArray());

        $this->assertSame(0, $result['found']);
    }
}
