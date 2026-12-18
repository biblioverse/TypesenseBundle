<?php

declare(strict_types=1);

namespace Biblioverse\TypesenseBundle\Tests\Query;

use Biblioverse\TypesenseBundle\Query\MultiSearchQuery;
use Biblioverse\TypesenseBundle\Query\SearchQuery;
use PHPUnit\Framework\TestCase;

class MultiSearchQueryTest extends TestCase
{
    public function testBuildsTheQueriesAndParameters(): void
    {
        $searchQueryWithCollectionAdapter = (new SearchQuery(q: 'dune', queryBy: 'title'))->withCollection('books');
        $authors = (new SearchQuery(q: 'dune', queryBy: 'name'))->withCollection('authors');

        $multiSearchQuery = MultiSearchQuery::create()->add($searchQueryWithCollectionAdapter)->add($authors)->page(2)->perPage(10);

        $this->assertSame([$searchQueryWithCollectionAdapter, $authors], $multiSearchQuery->getSearchQueries());
        $this->assertSame(['page' => 2, 'per_page' => 10], $multiSearchQuery->getQueryParameters());
    }

    public function testPassesAnyOtherParameter(): void
    {
        $multiSearchQuery = MultiSearchQuery::create()->parameter('query_by', 'title')->parameter('cache_ttl', 60)->perPage(5)->parameter('per_page', 20);

        $this->assertSame(['query_by' => 'title', 'cache_ttl' => 60, 'per_page' => 20], $multiSearchQuery->getQueryParameters());
    }

    public function testIsImmutable(): void
    {
        $multiSearchQuery = MultiSearchQuery::create();

        $multiSearchQuery->add((new SearchQuery(q: 'dune', queryBy: 'title'))->withCollection('books'))->page(2);

        $this->assertSame([], $multiSearchQuery->getSearchQueries());
        $this->assertSame([], $multiSearchQuery->getQueryParameters());
    }

    public function testRejectsAPageBelowOne(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        MultiSearchQuery::create()->page(0);
    }

    public function testRejectsANegativePerPage(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        MultiSearchQuery::create()->perPage(-1);
    }
}
