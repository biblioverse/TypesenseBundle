<?php

declare(strict_types=1);

namespace Biblioverse\TypesenseBundle\Tests\Query;

use Biblioverse\TypesenseBundle\Query\SearchQuery;
use Biblioverse\TypesenseBundle\Tests\RealInstanceTrait;
use PHPUnit\Framework\TestCase;
use Typesense\Collection;
use Typesense\Exceptions\ObjectNotFound;

class SearchQueryTypesenseTest extends TestCase
{
    use RealInstanceTrait;

    /**
     * @var string
     */
    private const COLLECTION = 'test_search_query';

    private Collection $collection;

    protected function setUp(): void
    {
        $client = $this->getClientOrSkip();
        $this->collection = $client->getCollection(self::COLLECTION);
        if ($this->collection->exists() === true) {
            $this->collection->delete();
        }
        $client->getCollections()->create([
            'name' => self::COLLECTION,
            'fields' => [['name' => 'title', 'type' => 'string']],
        ]);
    }

    protected function tearDown(): void
    {
        if (isset($this->collection) && $this->collection->exists() === true) {
            $this->collection->delete();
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
