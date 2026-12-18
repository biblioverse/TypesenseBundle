<?php

declare(strict_types=1);

namespace Biblioverse\TypesenseBundle\Query;

interface SearchQueryWithCollectionInterface extends SearchQueryInterface
{
    public function getCollection(): string;
}
