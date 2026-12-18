To use search results, you have two options:

1. Search with Hydrated results (your entities are hydrated from the search results)
2. Search without hydrated results (you get the raw Typesense results)

See also classes `SearchResults` vs `SearchResultsHydrated` to get more information about the result.


## 1. Search with Hydrated results
Every mapping that you have configured is automatically available as a `SearchCollectionInterface` service.

To use it, you can inject the service in your controller or service.
The name is composed of the collection name with the `Search` suffix.

Example: Given you have declared a collection named `books`, you can inject the service implementing the `SearchCollectionInterface` with the name `searchBooks`.

```php
use Biblioverse\TypesenseBundle\Search\SearchCollectionInterface;

class SearchHelper
{
    public function construct(private SearchCollectionInterface $searchBooks)
    {
    }
}
```

As an alternative, you can use the service id: `biblioverse_typesense.collection.<name>` where `<name>` is the collection name.


## Iterate over the hydrated results

```php
$searchResults = $search->search($query);

foreach ($searchResults as $result) {
    echo $result; // Your entity
}
```
You can use `searchRaw` to skip the hydration and get the raw Typesense result.


## 2. Search without hydrated results

Use the service `SearchInterface`:
```php
use Biblioverse\TypesenseBundle\Search\SearchInterface;
class SearchHelper
{
    public function construct(private SearchInterface $search)
    {
    }
}
```
## Iterate over raw results

```php
$searchResults = $search->search($query);

foreach ($searchResults as $result) {
    echo $result; // Your document
}
```

# Build the search query

To build the search query, you can use the `Biblioverse\TypesenseBundle\Query\SearchQuery` class.
There is a constructor with named parameters to help you build the query, it matches the Typesense API.

> Please always use named parameters. The order will likely change in the future.

```php
<?php
use Biblioverse\TypesenseBundle\Query\SearchQuery;

$query = new SearchQuery(q: 'my search', queryBy: 'name', filterBy: 'owner', sortBy: 'name:desc');
```

Typesense 30 renamed some parameters. Use the one matching your server, the other one is ignored by Typesense:

| Typesense 30+       | Before Typesense 30 |
|---------------------|---------------------|
| `curationTags`      | `overrideTags`      |
| `enableCurations`   | `enableOverrides`   |

Typesense 30 also adds `groupMaxCandidates`, `facetSampleSlope` and `validateFieldNames`.

# Synonym and curation sets

Since Typesense 30, synonyms and curation rules are top-level resources that can be shared between collections. They are available on the client (requires `typesense/typesense-php` 6):

```php
<?php
use Biblioverse\TypesenseBundle\Client\ClientInterface;

/** @var ClientInterface $client */
$client->getSynonymSets()->upsert('books-synonyms', [
    'items' => [['id' => 'scifi', 'synonyms' => ['sci-fi', 'science fiction']]],
]);

$client->getCurationSets()->upsert('books-curations', [
    'items' => [[
        'id' => 'pin-dune',
        'rule' => ['query' => 'dune', 'match' => 'exact'],
        'includes' => [['id' => '42', 'position' => 1]],
    ]],
]);
```

See the Typesense documentation on [synonyms](https://typesense.org/docs/30.2/api/synonyms.html) and [curation](https://typesense.org/docs/30.2/api/curation.html) to attach them to a collection.




# Pagination

Pagination is automatically provided by the Typesense API if you use the `page` and `per_page` parameters in the query.

```php

<?php
use Biblioverse\TypesenseBundle\Query\SearchQuery;

$query = new SearchQuery(q: 'my search', queryBy: 'name', perPage: 10);

```
On the result, you can for example use `getTotalPages()` and `getPage()`.

```php