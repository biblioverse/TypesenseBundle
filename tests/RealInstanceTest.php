<?php

declare(strict_types=1);

namespace Biblioverse\TypesenseBundle\Tests;

use PHPUnit\Framework\TestCase;

class RealInstanceTest extends TestCase
{
    use RealInstanceTrait;

    /**
     * @throws \Exception
     */
    public function testCanRetrieveMetrics(): void
    {
        $returnData = $this->getClientOrSkip()->getMetrics()->retrieve();
        $this->assertArrayHasKey('system_memory_used_bytes', $returnData);
    }
}
