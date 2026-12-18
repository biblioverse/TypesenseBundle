<?php

declare(strict_types=1);

namespace Biblioverse\TypesenseBundle\Search;

use Biblioverse\TypesenseBundle\Exception\SearchException;
use Biblioverse\TypesenseBundle\Query\MultiSearchQuery;
use Biblioverse\TypesenseBundle\Query\SearchQuery;
use Biblioverse\TypesenseBundle\Search\Results\SearchResults;
use Biblioverse\TypesenseBundle\Search\Results\SearchResultsHydrated;

interface SearchInterface
{
    /**
     * @throws SearchException
     */
    public function search(string $collectionName, SearchQuery $searchQuery): SearchResults;

    /**
     * Run several searches in one request, one result per search, hydrated with the entity mapped to its collection.
     *
     * @return list<SearchResultsHydrated<object>>
     *
     * @throws SearchException
     */
    public function multiSearch(MultiSearchQuery $multiSearchQuery): array;

    /**
     * Same as multiSearch(), with the raw Typesense results.
     *
     * @return list<SearchResults>
     *
     * @throws SearchException
     */
    public function multiSearchRaw(MultiSearchQuery $multiSearchQuery): array;

    /**
     * Run several searches in one request and merge their hits in a single result, hydrated with the entities of each collection.
     *
     * @return SearchResultsHydrated<object>
     *
     * @throws SearchException
     */
    public function union(MultiSearchQuery $multiSearchQuery): SearchResultsHydrated;

    /**
     * Same as union(), with the raw Typesense result.
     *
     * @throws SearchException
     */
    public function unionRaw(MultiSearchQuery $multiSearchQuery): SearchResults;
}
