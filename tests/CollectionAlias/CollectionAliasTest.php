<?php

namespace Biblioverse\TypesenseBundle\Tests\CollectionAlias;

use Biblioverse\TypesenseBundle\Client\ClientInterface;
use Biblioverse\TypesenseBundle\CollectionAlias\AliasException;
use Biblioverse\TypesenseBundle\CollectionAlias\CollectionAlias;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Typesense\Aliases;
use Typesense\Collection;
use Typesense\Exceptions\TypesenseClientError;

#[CoversClass(CollectionAlias::class)]
class CollectionAliasTest extends TestCase
{
    public function testTemplate(): void
    {
        $client = $this->createStub(ClientInterface::class);

        $collectionAlias = new CollectionAlias($client, 'pre-%s-suffix');

        // Suffix works
        $this->assertStringStartsWith('pre-books-suffix-', $collectionAlias->getName('books'));

        // Date is injected
        $this->assertStringStartsWith('pre-books-suffix-'.date('Y'), $collectionAlias->getName('books'));

        // Revert works
        $this->assertSame('books', $collectionAlias->revertName('pre-books-suffix-'.date('Y-m-d-H-i-s')));
    }

    public function testRevertNameWithTheDefaultTemplate(): void
    {
        $collectionAlias = new CollectionAlias($this->createStub(ClientInterface::class));

        $this->assertSame('books', $collectionAlias->revertName($collectionAlias->getName('books')));
        $this->assertSame('books', $collectionAlias->revertName('books'));
    }

    public function testRevertNameRejectsANameOutsideTheTemplate(): void
    {
        $collectionAlias = new CollectionAlias($this->createStub(ClientInterface::class), 'pre-%s-suffix');

        $this->expectException(AliasException::class);

        $collectionAlias->revertName('books-2026-01-01-10-00-00');
    }

    public function testSwitch(): void
    {
        $collection = $this->createStub(Collection::class);
        $aliases = $this->createMock(Aliases::class);

        $client = $this->createStub(ClientInterface::class);
        $client->method('getCollection')
            ->willReturn($collection);

        $client->method('getAliases')
            ->willReturn($aliases);

        $aliases->expects($this->once())
            ->method('upsert')
            ->with('books', ['collection_name' => 'books_alias']);

        $collectionAlias = new CollectionAlias($client);
        $collectionAlias->switch('books', 'books_alias');
    }

    public function testMissingAliasSwitch(): void
    {
        $collection = $this->createStub(Collection::class);
        $collection->method('retrieve')->willThrowException(new TypesenseClientError('Collection books_alias not found'));
        $aliases = $this->createMock(Aliases::class);

        $client = $this->createStub(ClientInterface::class);
        $client->method('getCollection')->willReturn($collection);

        $client->method('getAliases')
            ->willReturn($aliases);

        $aliases->expects($this->once())
            ->method('upsert')
            ->willThrowException(new TypesenseClientError('Collection books not found'));

        $collectionAlias = new CollectionAlias($client);

        try {
            $collectionAlias->switch('books', 'books_alias');
            $this->fail('Collection should be not found');
        } catch (\Exception $e) {
            $this->assertEquals('Collection books not found', $e->getMessage());
        }
    }
}
