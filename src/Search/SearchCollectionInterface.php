<?php

declare(strict_types=1);

namespace Biblioverse\TypesenseBundle\Search;

use Biblioverse\TypesenseBundle\Exception\SearchException;
use Biblioverse\TypesenseBundle\Query\SearchQuery;
use Biblioverse\TypesenseBundle\Query\SearchQueryInterface;
use Biblioverse\TypesenseBundle\Search\Results\SearchResults;
use Biblioverse\TypesenseBundle\Search\Results\SearchResultsHydrated;

/**
 * @template T of object
 */
interface SearchCollectionInterface
{
    /**
     * @return SearchResultsHydrated<T>
     *
     * @throws SearchException
     */
    public function search(SearchQuery $searchQuery): SearchResultsHydrated;

    /**
     * Run several searches on this collection in one request, one result per search.
     *
     * @param SearchQueryInterface[] $searchQueries
     *
     * @return list<SearchResultsHydrated<T>>
     *
     * @throws SearchException
     */
    public function multiSearch(array $searchQueries): array;

    public function searchRaw(SearchQuery $searchQuery): SearchResults;

    /**
     * Run several searches on this collection in one request, one result per search.
     *
     * @param SearchQueryInterface[] $searchQueries
     *
     * @return list<SearchResults>
     *
     * @throws SearchException
     */
    public function multiSearchRaw(array $searchQueries): array;
}
