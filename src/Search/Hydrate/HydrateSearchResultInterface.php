<?php

declare(strict_types=1);

namespace Biblioverse\TypesenseBundle\Search\Hydrate;

use Biblioverse\TypesenseBundle\CollectionAlias\AliasException;
use Biblioverse\TypesenseBundle\Search\Results\SearchResults;
use Biblioverse\TypesenseBundle\Search\Results\SearchResultsHydrated;

/**
 * @template T of object
 */
interface HydrateSearchResultInterface
{
    /**
     * @param class-string<T> $class
     *
     * @return SearchResultsHydrated<T>
     */
    public function hydrate(string $class, SearchResults $searchResults): SearchResultsHydrated;

    /**
     * Hydrate the result of a search with the entity mapped to the collection (the collection name as configured).
     *
     * @return SearchResultsHydrated<object>
     *
     * @throws \LogicException When the collection is not mapped to an entity
     */
    public function hydrateCollection(string $collection, SearchResults $searchResults): SearchResultsHydrated;

    /**
     * Hydrate the hits of a union search, which can come from several collections.
     *
     * A document returned by several searches is only listed once.
     *
     * @return SearchResultsHydrated<object> Entities in the order of the hits, indexed by "<collection>_<id>"
     *
     * @throws \LogicException When a hit has no collection, or its collection is not mapped to an entity
     * @throws AliasException  When a collection name does not match the collection template
     */
    public function hydrateUnion(SearchResults $searchResults): SearchResultsHydrated;
}
