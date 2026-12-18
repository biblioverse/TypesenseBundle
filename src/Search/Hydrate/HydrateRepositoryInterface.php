<?php

declare(strict_types=1);

namespace Biblioverse\TypesenseBundle\Search\Hydrate;

use Doctrine\Common\Collections\Collection;

/**
 * @template T of object
 */
interface HydrateRepositoryInterface
{
    /**
     * @param list<int|string> $ids Primary keys, as integers for integer keys
     *
     * @return Collection<int, T>
     */
    public function findByIds(array $ids): Collection;
}
