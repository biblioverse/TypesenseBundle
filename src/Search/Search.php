<?php

namespace Biblioverse\TypesenseBundle\Search;

use Biblioverse\TypesenseBundle\Client\ClientInterface;
use Biblioverse\TypesenseBundle\Exception\SearchException;
use Biblioverse\TypesenseBundle\Query\MultiSearchQuery;
use Biblioverse\TypesenseBundle\Query\SearchQuery;
use Biblioverse\TypesenseBundle\Query\SearchQueryWithCollectionInterface;
use Biblioverse\TypesenseBundle\Search\Hydrate\HydrateSearchResultInterface;
use Biblioverse\TypesenseBundle\Search\Results\SearchResults;
use Biblioverse\TypesenseBundle\Search\Results\SearchResultsHydrated;
use Http\Client\Exception;
use Typesense\Exceptions\TypesenseClientError;

class Search implements SearchInterface
{
    /**
     * @param HydrateSearchResultInterface<object>|null $hydrateSearchResult Needed by multiSearch() and union() only
     */
    public function __construct(
        private readonly ClientInterface $client,
        private readonly ?HydrateSearchResultInterface $hydrateSearchResult = null,
    ) {
    }

    /**
     * @throws SearchException
     */
    public function search(string $collectionName, SearchQuery $searchQuery): SearchResults
    {
        try {
            /** @var array<string, mixed> $result */
            $result = $this->client->getCollection($collectionName)
                ->documents->search($searchQuery->toArray());

            return new SearchResults($result);
        } catch (TypesenseClientError|Exception $e) {
            throw new SearchException($e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * @return list<SearchResults>
     *
     * @throws SearchException
     */
    public function multiSearchRaw(MultiSearchQuery $multiSearchQuery): array
    {
        try {
            /** @var array{results?: list<array<string, mixed>>} $rawResult */
            $rawResult = $this->client->getMultiSearch()
                ->perform(['searches' => $this->toSearches($multiSearchQuery)], $multiSearchQuery->getQueryParameters());
        } catch (TypesenseClientError|Exception $e) {
            throw new SearchException($e->getMessage(), $e->getCode(), $e);
        }

        $response = [];
        foreach ($rawResult['results'] ?? [] as $index => $result) {
            if (isset($result['error'], $result['code'])) {
                $this->throwTypesenseError(sprintf('Multi-search sub-result error at %d', $index), $result);
            }
            $response[] = new SearchResults($result);
        }

        return $response;
    }

    /**
     * @throws SearchException
     */
    public function unionRaw(MultiSearchQuery $multiSearchQuery): SearchResults
    {
        try {
            /** @var array<string, mixed> $result */
            $result = $this->client->getMultiSearch()
                ->perform(['union' => true, 'searches' => $this->toSearches($multiSearchQuery)], $multiSearchQuery->getQueryParameters());
        } catch (TypesenseClientError|Exception $e) {
            throw new SearchException($e->getMessage(), $e->getCode(), $e);
        }

        if (isset($result['error'], $result['code'])) {
            $this->throwTypesenseError('Union search error', $result);
        }

        return new SearchResults($result);
    }

    /**
     * @return list<SearchResultsHydrated<object>>
     *
     * @throws SearchException
     */
    public function multiSearch(MultiSearchQuery $multiSearchQuery): array
    {
        $hydrateSearchResult = $this->getHydrateSearchResult();

        return array_map(
            static fn (SearchResults $searchResults, SearchQueryWithCollectionInterface $searchQueryWithCollection): SearchResultsHydrated => $hydrateSearchResult->hydrateCollection($searchQueryWithCollection->getCollection(), $searchResults),
            $this->multiSearchRaw($multiSearchQuery),
            $multiSearchQuery->getSearchQueries(),
        );
    }

    /**
     * @return SearchResultsHydrated<object>
     *
     * @throws SearchException
     */
    public function union(MultiSearchQuery $multiSearchQuery): SearchResultsHydrated
    {
        return $this->getHydrateSearchResult()->hydrateUnion($this->unionRaw($multiSearchQuery));
    }

    /**
     * @return HydrateSearchResultInterface<object>
     */
    private function getHydrateSearchResult(): HydrateSearchResultInterface
    {
        return $this->hydrateSearchResult ?? throw new \LogicException(sprintf('Hydrating results needs a %s, pass it to the %s constructor.', HydrateSearchResultInterface::class, self::class));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function toSearches(MultiSearchQuery $multiSearchQuery): array
    {
        return array_map(
            static fn (SearchQueryWithCollectionInterface $searchQueryWithCollection): array => ['collection' => $searchQueryWithCollection->getCollection()] + $searchQueryWithCollection->toArray(),
            $multiSearchQuery->getSearchQueries(),
        );
    }

    /**
     * @param array<string, mixed> $result
     */
    private function throwTypesenseError(string $context, array $result): never
    {
        $code = is_int($result['code']) ? $result['code'] : 0;
        $error = is_string($result['error']) ? $result['error'] : 'Error';

        throw new SearchException(sprintf('%s: %s', $context, $error), $code);
    }
}
