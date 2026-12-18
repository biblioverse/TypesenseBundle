<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Set\ValueObject\LevelSetList;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    ->withSkipPath('kernel/*')
    ->withSets([LevelSetList::UP_TO_PHP_81])
    ->withDowngradeSets(php83: true)
    ->withPreparedSets(deadCode: true, codeQuality: true, privatization: true, naming: true, doctrineCodeQuality: true, symfonyCodeQuality: true)
    ;
