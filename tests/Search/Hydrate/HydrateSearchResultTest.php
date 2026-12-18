<?php

namespace Biblioverse\TypesenseBundle\Tests\Search\Hydrate;

use Biblioverse\TypesenseBundle\Search\Hydrate\HydrateSearchResult;
use Biblioverse\TypesenseBundle\Search\Results\SearchResults;
use Biblioverse\TypesenseBundle\Tests\Entity\Product;
use Biblioverse\TypesenseBundle\Tests\KernelTestCase;

class HydrateSearchResultTest extends KernelTestCase
{
    public function testHydrateWithIdIndexes(): void
    {
        $searchResults = new SearchResults(['hits' => [
            ['document' => ['id' => 1]],
            ['document' => ['id' => 2]],
        ]]);

        $searchResultsHydrated = $this->get(HydrateSearchResult::class)->hydrate(Product::class, $searchResults);

        $objects = iterator_to_array($searchResultsHydrated->getIterator());
        $this->assertCount(2, $objects);
        $this->assertArrayHasKey(1, $objects);
        $this->assertArrayHasKey(2, $objects);
        $this->assertInstanceOf(Product::class, $objects[1]);
        $this->assertInstanceOf(Product::class, $objects[2]);
    }

    public function testHydrateKeepsTheHitOrder(): void
    {
        $searchResults = new SearchResults(['hits' => [
            ['document' => ['id' => '3']],
            ['document' => ['id' => '999']],
            ['document' => ['id' => '1']],
            ['document' => ['id' => '2']],
        ]]);

        $objects = $this->get(HydrateSearchResult::class)->hydrate(Product::class, $searchResults)->getResults();

        $this->assertSame([3, 1, 2], array_keys($objects));
    }

    public function testHydrateCollectionKeepsTheHitOrder(): void
    {
        $searchResults = new SearchResults(['hits' => [['document' => ['id' => '5']], ['document' => ['id' => '4']]]]);

        $objects = $this->get(HydrateSearchResult::class)->hydrateCollection('products', $searchResults)->getResults();

        $this->assertSame([5, 4], array_keys($objects));
    }

    public function testHydrateEmpty(): void
    {
        $searchResults = new SearchResults(['hits' => []]);

        $searchResultsHydrated = $this->get(HydrateSearchResult::class)->hydrate(Product::class, $searchResults);

        $objects = iterator_to_array($searchResultsHydrated->getIterator());
        $this->assertCount(0, $objects);
    }

    public function testHydrateInvalidIds(): void
    {
        $searchResults = new SearchResults(['hits' => [['document' => ['no_id' => 'a']]]]);

        $searchResultsHydrated = $this->get(HydrateSearchResult::class)->hydrate(Product::class, $searchResults);

        $objects = iterator_to_array($searchResultsHydrated->getIterator());
        $this->assertCount(0, $objects);
    }

    public function testHydrateCollectionUsesTheMappedEntity(): void
    {
        $searchResults = new SearchResults(['hits' => [['document' => ['id' => '4']], ['document' => ['id' => '5']]]]);

        $objects = $this->get(HydrateSearchResult::class)->hydrateCollection('products', $searchResults)->getResults();

        $this->assertCount(2, $objects);
        $this->assertContainsOnlyInstancesOf(Product::class, $objects);
    }

    public function testHydrateCollectionRejectsUnknownCollection(): void
    {
        $this->expectException(\LogicException::class);

        $this->get(HydrateSearchResult::class)->hydrateCollection('unknown', new SearchResults(['hits' => []]));
    }

    public function testHydrateUnionKeepsTheHitOrderAndSkipsMissingEntities(): void
    {
        $searchResults = new SearchResults(['hits' => [
            ['collection' => 'products-2026-01-01-10-00-00', 'document' => ['id' => '3']],
            ['collection' => 'products-2026-01-01-10-00-00', 'document' => ['id' => '999']],
            ['collection' => 'products-2026-01-01-10-00-00', 'document' => ['id' => '1']],
        ]]);

        $objects = $this->get(HydrateSearchResult::class)->hydrateUnion($searchResults)->getResults();

        $this->assertSame(['products_3', 'products_1'], array_keys($objects));
        $this->assertContainsOnlyInstancesOf(Product::class, $objects);
    }

    public function testHydrateUnionListsADocumentFoundByTwoSearchesOnce(): void
    {
        $searchResults = new SearchResults(['hits' => [
            ['collection' => 'products-2026-01-01-10-00-00', 'document' => ['id' => '2']],
            ['collection' => 'products-2026-01-01-10-00-00', 'document' => ['id' => '2']],
        ]]);

        $objects = $this->get(HydrateSearchResult::class)->hydrateUnion($searchResults)->getResults();

        $this->assertSame(['products_2'], array_keys($objects));
    }

    public function testHydrateUnionRejectsUnknownCollection(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('No entity is mapped to the collection "unknown"');

        $this->get(HydrateSearchResult::class)->hydrateUnion(new SearchResults(['hits' => [
            ['collection' => 'unknown', 'document' => ['id' => '1']],
        ]]));
    }

    public function testHydrateUnionRejectsHitsWithoutCollection(): void
    {
        $this->expectException(\LogicException::class);

        $this->get(HydrateSearchResult::class)->hydrateUnion(new SearchResults(['hits' => [
            ['document' => ['id' => '1']],
        ]]));
    }
}
