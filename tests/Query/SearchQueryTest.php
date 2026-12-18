<?php

declare(strict_types=1);

namespace Biblioverse\TypesenseBundle\Tests\Query;

use Biblioverse\TypesenseBundle\Query\SearchQuery;
use PHPUnit\Framework\TestCase;

class SearchQueryTest extends TestCase
{
    public function testTypesense30Parameters(): void
    {
        $query = new SearchQuery(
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
        ], $query->toArray());
    }

    public function testPreTypesense30ParametersAreStillSent(): void
    {
        $query = new SearchQuery(q: '*', queryBy: 'title', enableOverrides: false, overrideTags: 'promo');

        $this->assertFalse($query->getParameter('enable_overrides'));
        $this->assertSame('promo', $query->getParameter('override_tags'));
        $this->assertArrayNotHasKey('enable_curations', $query->toArray());
        $this->assertArrayNotHasKey('curation_tags', $query->toArray());
    }
}
