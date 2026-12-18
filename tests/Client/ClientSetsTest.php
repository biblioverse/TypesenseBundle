<?php

declare(strict_types=1);

namespace Biblioverse\TypesenseBundle\Tests\Client;

use Biblioverse\TypesenseBundle\Client\ClientInterface;
use Biblioverse\TypesenseBundle\Tests\RealInstanceTrait;
use PHPUnit\Framework\TestCase;
use Typesense\SynonymSets;

class ClientSetsTest extends TestCase
{
    use RealInstanceTrait;

    private const string NAME = 'test-client-sets';

    private ClientInterface $client;

    protected function setUp(): void
    {
        if (!class_exists(SynonymSets::class)) {
            $this->markTestSkipped('Requires typesense/typesense-php 6');
        }
        $this->client = $this->getClientOrSkip();
    }

    public function testSynonymSets(): void
    {
        $synonymSets = $this->client->getSynonymSets();
        $synonymSets->upsert(self::NAME, ['items' => [['id' => 'phones', 'synonyms' => ['phone', 'smartphone']]]]);

        $synonymSet = $synonymSets[self::NAME];
        /** @var array{items: list<array<string, mixed>>} $retrieved */
        $retrieved = $synonymSet->retrieve();
        $this->assertSame([['id' => 'phones', 'synonyms' => ['phone', 'smartphone']]], $this->stripDefaults($retrieved['items']));

        $synonymSet->delete();
        $this->assertNotContains(self::NAME, array_column($synonymSets->retrieve(), 'name'));
    }

    public function testCurationSets(): void
    {
        $curationSets = $this->client->getCurationSets();
        $curationSets->upsert(self::NAME, ['items' => [[
            'id' => 'pin-apple',
            'rule' => ['query' => 'apple', 'match' => 'exact'],
            'includes' => [['id' => '1', 'position' => 1]],
        ]]]);

        $curationSet = $curationSets[self::NAME];
        /** @var array{items: list<array<string, mixed>>} $retrieved */
        $retrieved = $curationSet->retrieve();
        $this->assertSame(['pin-apple'], array_column($retrieved['items'], 'id'));

        $curationSet->delete();
        $this->assertNotContains(self::NAME, array_column($curationSets->retrieve(), 'name'));
    }

    /**
     * @param list<array<string, mixed>> $items
     *
     * @return list<array<string, mixed>>
     */
    private function stripDefaults(array $items): array
    {
        return array_map(fn (array $item): array => array_intersect_key($item, ['id' => true, 'synonyms' => true]), $items);
    }
}
