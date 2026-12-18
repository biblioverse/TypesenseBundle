<?php

namespace Biblioverse\TypesenseBundle\Search\Hydrate;

use Biblioverse\TypesenseBundle\CollectionAlias\CollectionAliasInterface;
use Biblioverse\TypesenseBundle\Search\Results\AbstractSearchResults;
use Biblioverse\TypesenseBundle\Search\Results\SearchResults;
use Biblioverse\TypesenseBundle\Search\Results\SearchResultsHydrated;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;

/**
 * @template T of object
 *
 * @implements HydrateSearchResultInterface<T>
 *
 * @phpstan-import-type Hit from AbstractSearchResults
 */
class HydrateSearchResult implements HydrateSearchResultInterface
{
    /**
     * @param array<class-string, list<string>> $entityMapping Collections of each entity class
     */
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CollectionAliasInterface $collectionAlias,
        private readonly array $entityMapping = [],
    ) {
    }

    /**
     * @param class-string<T> $class
     *
     * @return SearchResultsHydrated<T>
     *
     * @throws \Exception
     */
    public function hydrate(string $class, SearchResults $searchResults): SearchResultsHydrated
    {
        /** @var SearchResultsHydrated<T> $searchResultsHydrated */
        $searchResultsHydrated = SearchResultsHydrated::fromResultAndCollection($searchResults, $this->findEntities($class, $searchResults->getHits()));

        return $searchResultsHydrated;
    }

    /**
     * @return SearchResultsHydrated<object>
     *
     * @throws \Exception
     */
    public function hydrateCollection(string $collection, SearchResults $searchResults): SearchResultsHydrated
    {
        $class = $this->getEntityClass($collection);

        /** @var SearchResultsHydrated<object> $searchResultsHydrated */
        $searchResultsHydrated = SearchResultsHydrated::fromResultAndCollection($searchResults, $this->findEntities($class, $searchResults->getHits()));

        return $searchResultsHydrated;
    }

    /**
     * @return SearchResultsHydrated<object>
     *
     * @throws \Exception
     */
    public function hydrateUnion(SearchResults $searchResults): SearchResultsHydrated
    {
        $hits = $searchResults->getHits();
        $collectionNames = [];
        $hitCollections = [];
        $hitsByCollection = [];
        foreach ($hits as $index => $hit) {
            $realName = $hit['collection'] ?? throw new \LogicException('Hits of a union search have a collection, this one has none.');
            $collectionNames[$realName] ??= $this->collectionAlias->revertName($realName);
            $hitCollections[$index] = $collectionNames[$realName];
            $hitsByCollection[$collectionNames[$realName]][$index] = $hit;
        }

        $entitiesByCollection = [];
        foreach ($hitsByCollection as $collection => $collectionHits) {
            $class = $this->getEntityClass($collection);
            $entitiesByCollection[$collection] = $this->findEntities($class, $collectionHits);
        }

        $hydratedResults = [];
        foreach ($hits as $index => $hit) {
            $collection = $hitCollections[$index];
            $id = $this->getDocumentId($hit);
            if ($id !== null && isset($entitiesByCollection[$collection][$id])) {
                $hydratedResults[$collection.'_'.$id] = $entitiesByCollection[$collection][$id];
            }
        }

        return SearchResultsHydrated::fromResultAndCollection($searchResults, $hydratedResults);
    }

    /**
     * @template E of object
     *
     * @param class-string<E> $class
     * @param array<int, Hit> $hits
     *
     * @return array<string, E> Entities indexed by id, in the order of the hits
     */
    private function findEntities(string $class, array $hits): array
    {
        $classMetadata = $this->entityManager->getClassMetadata($class);
        // TODO Support of composed primary keys ?
        if ($classMetadata->isIdentifierComposite) {
            return [];
        }
        $primaryKeyName = $this->getIdNameFromMetadata($classMetadata);
        $isIntegerKey = in_array($classMetadata->getTypeOfField($primaryKeyName), ['integer', 'smallint', 'bigint'], true);

        $ids = [];
        foreach ($hits as $hit) {
            $id = $this->getDocumentId($hit);
            if ($id !== null) {
                $ids[] = $isIntegerKey ? (int) $id : $id;
            }
        }

        if ($ids === []) {
            return [];
        }

        $entityRepository = $this->entityManager->getRepository($class);
        if ($entityRepository instanceof HydrateRepositoryInterface) {
            /** @var array<int|string, E> $entities */
            $entities = $entityRepository->findByIds($ids)->toArray();

            return $this->sortByHits($classMetadata, $hits, $entities);
        }

        // Build a basic query to fetch the entities by their primary key
        $query = $entityRepository->createQueryBuilder('e')
            ->where('e.'.$primaryKeyName.' IN (:ids)')
            ->indexBy('e', 'e.'.$primaryKeyName)
            ->setParameter('ids', $ids)
            ->getQuery();

        /** @var array<int|string, E> $entities */
        $entities = (array) $query->getResult();

        return $this->sortByHits($classMetadata, $hits, $entities);
    }

    /**
     * @template E of object
     *
     * @param ClassMetadata<E>     $classMetadata
     * @param array<int, Hit>      $hits
     * @param array<int|string, E> $entities
     *
     * @return array<string, E>
     */
    private function sortByHits(ClassMetadata $classMetadata, array $hits, array $entities): array
    {
        $entitiesById = [];
        foreach ($entities as $entity) {
            $identifier = $classMetadata->getIdentifierValues($entity);
            $id = reset($identifier);
            if (is_scalar($id)) {
                $entitiesById[(string) $id] = $entity;
            }
        }

        $sorted = [];
        foreach ($hits as $hit) {
            $id = $this->getDocumentId($hit);
            if ($id !== null && isset($entitiesById[$id])) {
                $sorted[$id] = $entitiesById[$id];
            }
        }

        return $sorted;
    }

    /**
     * @param Hit $hit
     */
    private function getDocumentId(array $hit): ?string
    {
        $id = $hit['document']['id'] ?? null;

        return is_scalar($id) ? (string) $id : null;
    }

    /**
     * @return class-string
     */
    private function getEntityClass(string $collection): string
    {
        foreach ($this->entityMapping as $class => $collections) {
            if (in_array($collection, $collections, true)) {
                return $class;
            }
        }

        throw new \LogicException(sprintf('No entity is mapped to the collection "%s".', $collection));
    }

    /**
     * @param ClassMetadata<object> $classMetadata
     */
    private function getIdNameFromMetadata(ClassMetadata $classMetadata): string
    {
        $identifiers = $classMetadata->getIdentifier();
        if ($identifiers === []) {
            throw new \BadMethodCallException('Unable to read identifier field for class '.$classMetadata->getName());
        }

        return $identifiers[0];
    }
}
