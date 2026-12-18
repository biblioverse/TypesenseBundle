<?php

declare(strict_types=1);

namespace Biblioverse\TypesenseBundle\Tests\Search;

use Biblioverse\TypesenseBundle\Query\MultiSearchQuery;
use Biblioverse\TypesenseBundle\Query\SearchQuery;
use Biblioverse\TypesenseBundle\Query\SearchQueryWithCollectionInterface;
use Biblioverse\TypesenseBundle\Search\Hydrate\HydrateSearchResultInterface;
use Biblioverse\TypesenseBundle\Search\Results\SearchResults;
use Biblioverse\TypesenseBundle\Search\Results\SearchResultsHydrated;
use Biblioverse\TypesenseBundle\Search\Search;
use Biblioverse\TypesenseBundle\Search\SearchCollection;
use Biblioverse\TypesenseBundle\Tests\Entity\Product;
use PHPUnit\Framework\TestCase;

class SearchCollectionTest extends TestCase
{
    public function testMultiSearchRawSearchesTheCollection(): void
    {
        $results = [new SearchResults(['found' => 1]), new SearchResults(['found' => 2])];

        $search = $this->createMock(Search::class);
        $search->expects($this->once())
            ->method('multiSearchRaw')
            ->with($this->callback(static fn (MultiSearchQuery $multiSearchQuery): bool => array_map(
                static fn (SearchQueryWithCollectionInterface $searchQueryWithCollection): string => $searchQueryWithCollection->getCollection(),
                $multiSearchQuery->getSearchQueries(),
            ) === ['books', 'books']))
            ->willReturn($results);

        $searchCollection = new SearchCollection('books', Product::class, $search, $this->createStub(HydrateSearchResultInterface::class));

        $this->assertSame($results, $searchCollection->multiSearchRaw($this->queries()));
    }

    public function testMultiSearchHydratesEachResult(): void
    {
        $search = $this->createStub(Search::class);
        $search->method('multiSearchRaw')->willReturn([new SearchResults(['found' => 1]), new SearchResults(['found' => 2])]);

        /** @var SearchResultsHydrated<object> $searchResultsHydrated */
        $searchResultsHydrated = SearchResultsHydrated::fromPayload([]);
        $hydrator = $this->createMock(HydrateSearchResultInterface::class);
        $hydrator->expects($this->exactly(2))->method('hydrate')->with(Product::class)->willReturn($searchResultsHydrated);

        $searchCollection = new SearchCollection('books', Product::class, $search, $hydrator);

        $this->assertSame([$searchResultsHydrated, $searchResultsHydrated], $searchCollection->multiSearch($this->queries()));
    }

    /**
     * @return list<SearchQuery>
     */
    private function queries(): array
    {
        return [new SearchQuery(q: 'a', queryBy: 'title'), new SearchQuery(q: 'b', queryBy: 'title')];
    }
}
