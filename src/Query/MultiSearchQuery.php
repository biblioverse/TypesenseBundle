<?php

declare(strict_types=1);

namespace Biblioverse\TypesenseBundle\Query;

/**
 * Searches sent in one request by SearchInterface::multiSearch() or union(). Immutable: every method returns a copy.
 */
final readonly class MultiSearchQuery
{
    /**
     * @param list<SearchQueryWithCollectionInterface> $searchQueries
     * @param array<string, scalar>                    $parameters
     */
    private function __construct(
        private array $searchQueries = [],
        private array $parameters = [],
    ) {
    }

    public static function create(): self
    {
        return new self();
    }

    public function add(SearchQueryWithCollectionInterface $searchQueryWithCollection): self
    {
        return new self([...$this->searchQueries, $searchQueryWithCollection], $this->parameters);
    }

    /**
     * Page of the merged hits for union(), page of every search for multiSearch() (takes precedence over the page of the queries).
     */
    public function page(int $page): self
    {
        if ($page < 1) {
            throw new \InvalidArgumentException(sprintf('The page must be 1 or more, %d given.', $page));
        }

        return $this->parameter('page', $page);
    }

    /**
     * Hits per page of the merged hits for union(), of every search for multiSearch() (takes precedence over the per page of the queries).
     */
    public function perPage(int $perPage): self
    {
        if ($perPage < 0) {
            throw new \InvalidArgumentException(sprintf('The number of hits per page must be 0 or more, %d given.', $perPage));
        }

        return $this->parameter('per_page', $perPage);
    }

    /**
     * Any other common parameter of the multi_search request (e.g. query_by shared by all the searches, cache_ttl).
     * It takes precedence over the same parameter of the queries.
     *
     * @see https://typesense.org/docs/30.2/api/federated-multi-search.html
     */
    public function parameter(string $name, string|int|float|bool $value): self
    {
        return new self($this->searchQueries, [...$this->parameters, $name => $value]);
    }

    /**
     * @return list<SearchQueryWithCollectionInterface>
     */
    public function getSearchQueries(): array
    {
        return $this->searchQueries;
    }

    /**
     * @return array<string, scalar> Query parameters of the multi_search request
     */
    public function getQueryParameters(): array
    {
        return $this->parameters;
    }
}
