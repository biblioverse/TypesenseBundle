<?php

declare(strict_types=1);

namespace Biblioverse\TypesenseBundle\CollectionAlias;

interface CollectionAliasInterface
{
    public function getName(string $name): string;

    /**
     * Get the configured collection name back from a name built by getName() (e.g. the collection of a union search hit).
     * Only collection templates using a single "%s" placeholder are supported.
     *
     * @throws AliasException When the name does not match the collection template
     */
    public function revertName(string $name): string;

    public function switch(string $shortName, string $longName): void;
}
