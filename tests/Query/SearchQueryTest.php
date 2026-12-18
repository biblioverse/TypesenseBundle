<?php

declare(strict_types=1);

namespace Biblioverse\TypesenseBundle\Tests\Query;

use Biblioverse\TypesenseBundle\Query\SearchQuery;
use PHPUnit\Framework\TestCase;

class SearchQueryTest extends TestCase
{
    public function testTypesense30Parameters(): void
    {
        $searchQuery = new SearchQuery(
            q: '*',
            queryBy: 'title',
            enableCurations: false,
            validateFieldNames: false,
            facetSampleSlope: 0.5,
            groupMaxCandidates: 100,
            curationTags: 'promo,featured',
        );

        $this->assertSame([
            'curation_tags' => 'promo,featured',
            'enable_curations' => false,
            'facet_sample_slope' => 0.5,
            'group_max_candidates' => 100,
            'q' => '*',
            'query_by' => 'title',
            'validate_field_names' => false,
        ], $searchQuery->toArray());
    }

    public function testPreTypesense30ParametersAreStillSent(): void
    {
        $searchQuery = new SearchQuery(q: '*', queryBy: 'title', enableOverrides: false, overrideTags: 'promo');

        $this->assertFalse($searchQuery->getParameter('enable_overrides'));
        $this->assertSame('promo', $searchQuery->getParameter('override_tags'));
        $this->assertArrayNotHasKey('enable_curations', $searchQuery->toArray());
        $this->assertArrayNotHasKey('curation_tags', $searchQuery->toArray());
    }

    public function testWithCollection(): void
    {
        $searchQuery = new SearchQuery(q: 'dune', queryBy: 'title');

        $searchQueryWithCollectionAdapter = $searchQuery->withCollection('books');

        $this->assertSame('books', $searchQueryWithCollectionAdapter->getCollection());
        $this->assertSame($searchQuery->toArray(), $searchQueryWithCollectionAdapter->toArray());
    }
}
