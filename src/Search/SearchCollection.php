<?php

namespace Biblioverse\TypesenseBundle\Search;

use Biblioverse\TypesenseBundle\Query\MultiSearchQuery;
use Biblioverse\TypesenseBundle\Query\SearchQuery;
use Biblioverse\TypesenseBundle\Query\SearchQueryInterface;
use Biblioverse\TypesenseBundle\Query\SearchQueryWithCollectionAdapter;
use Biblioverse\TypesenseBundle\Search\Hydrate\HydrateSearchResultInterface;
use Biblioverse\TypesenseBundle\Search\Results\SearchResults;
use Biblioverse\TypesenseBundle\Search\Results\SearchResultsHydrated;

/**
 * @template T of object
 *
 * @implements SearchCollectionInterface<T>
 */
class SearchCollection implements SearchCollectionInterface
{
    /**
     * @param class-string<T>                 $entityClass
     * @param HydrateSearchResultInterface<T> $hydrateSearchResult
     */
    public function __construct(
        private readonly string $collectionName,
        private readonly string $entityClass,
        private readonly Search $search,
        private readonly HydrateSearchResultInterface $hydrateSearchResult,
    ) {
    }

    public function searchRaw(SearchQuery $searchQuery): SearchResults
    {
        return $this->search->search($this->collectionName, $searchQuery);
    }

    public function search(SearchQuery $searchQuery): SearchResultsHydrated
    {
        $searchResults = $this->search->search($this->collectionName, $searchQuery);

        return $this->hydrateSearchResult->hydrate($this->entityClass, $searchResults);
    }

    /**
     * @param SearchQueryInterface[] $searchQueries
     *
     * @return list<SearchResultsHydrated<T>>
     */
    public function multiSearch(array $searchQueries): array
    {
        return array_map(
            fn (SearchResults $searchResults): SearchResultsHydrated => $this->hydrateSearchResult->hydrate($this->entityClass, $searchResults),
            $this->multiSearchRaw($searchQueries),
        );
    }

    /**
     * @param SearchQueryInterface[] $searchQueries
     *
     * @return list<SearchResults>
     */
    public function multiSearchRaw(array $searchQueries): array
    {
        $multiSearchQuery = MultiSearchQuery::create();
        foreach ($searchQueries as $searchQuery) {
            $multiSearchQuery = $multiSearchQuery->add(new SearchQueryWithCollectionAdapter($searchQuery, $this->collectionName));
        }

        return $this->search->multiSearchRaw($multiSearchQuery);
    }
}
