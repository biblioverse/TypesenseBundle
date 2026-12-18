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

# Multi search

## On one collection

To run several searches on the same collection in one request, use `multiSearch()` on the collection service. It returns a list of `SearchResultsHydrated`, one per query and in the same order, each one iterating over your entities in the order of the hits:

```php
<?php
use Biblioverse\TypesenseBundle\Query\SearchQuery;

[$byTitle, $byAuthor] = $this->searchBooks->multiSearch([
    new SearchQuery(q: 'dune', queryBy: 'title'),
    new SearchQuery(q: 'herbert', queryBy: 'authors'),
]);

echo $byTitle->getFound(); // Number of books matching the first query

foreach ($byTitle as $book) {
    echo $book->getTitle(); // A Book entity
}
```

`multiSearchRaw()` takes the same queries but returns a list of `SearchResults`, iterating over the raw Typesense documents (arrays) instead of entities.

## On several collections

To search several collections, inject `Biblioverse\TypesenseBundle\Search\SearchInterface` and build a `MultiSearchQuery`: add each query with the collection to search, attached by `withCollection()` (the collection name as configured).

`multiSearch()` returns a list of `SearchResultsHydrated`, one per query and in the same order, each one iterating, in the order of the hits, over the entities mapped to its collection:

```php
<?php
use Biblioverse\TypesenseBundle\Query\MultiSearchQuery;
use Biblioverse\TypesenseBundle\Query\SearchQuery;

[$books, $authors] = $search->multiSearch(MultiSearchQuery::create()
    ->add((new SearchQuery(q: 'dune', queryBy: 'title'))->withCollection('books'))
    ->add((new SearchQuery(q: 'herbert', queryBy: 'name'))->withCollection('authors'))
);

echo $books->getFound(); // Number of books matching the first query

foreach ($books as $book) {
    echo $book->getTitle(); // A Book entity
}

foreach ($authors as $author) {
    echo $author->getName(); // An Author entity
}
```

`multiSearchRaw()` takes the same `MultiSearchQuery` but returns a list of `SearchResults`, iterating over the raw Typesense documents (arrays):

```php
<?php
[$books, $authors] = $search->multiSearchRaw($multiSearchQuery);

foreach ($books as $document) {
    echo $document['title']; // A document of the books collection (array)
}

foreach ($authors as $document) {
    echo $document['name']; // A document of the authors collection (array)
}
```

`MultiSearchQuery` is immutable: each method returns a new instance. Besides `page()` and `perPage()`, `parameter()` sets any other common parameter of the request, e.g. `->parameter('query_by', 'title')` shared by all the searches (a common parameter takes precedence over the same parameter of a query), see the [Typesense documentation](https://typesense.org/docs/30.2/api/federated-multi-search.html#multi-search-parameters).

# Union search

`SearchInterface::union()` takes the same `MultiSearchQuery` but merges the hits of all the queries in a single, paginated result (requires Typesense 28 or later). `page()` and `perPage()` apply to the merged hits.

It returns a `SearchResultsHydrated` iterating over entities of different classes, in the order of the hits and indexed by `<collection>_<id>`:

```php
<?php
$result = $search->union(MultiSearchQuery::create()
    ->add((new SearchQuery(q: 'dune', queryBy: 'title'))->withCollection('books'))
    ->add((new SearchQuery(q: 'dune', queryBy: 'name'))->withCollection('authors'))
    ->page(1)
    ->perPage(10)
);

echo $result->getFound();     // Number of hits of all the queries together
echo $result->getTotalPage(); // Number of pages of the merged hits

foreach ($result as $key => $entity) {
    // $key is e.g. "books_42"
    if ($entity instanceof Book) {
        echo $entity->getTitle();
    } elseif ($entity instanceof Author) {
        echo $entity->getName();
    }
}
```

- a hit whose entity is not in the database is skipped;
- a document returned by several searches is only listed once;
- a hit from a collection that is not mapped to an entity throws a `LogicException`;
- an error reported by Typesense (unknown collection, invalid `sort_by`...) throws a `SearchException` with the Typesense code, although Typesense answers it with a 200.

`unionRaw()` returns the raw `SearchResults` instead, iterating over the Typesense documents (arrays) of all the collections, in the order of the hits:

```php
<?php
$result = $search->unionRaw($multiSearchQuery);

foreach ($result as $document) {
    echo $document['id']; // A document of the books or of the authors collection (array)
}
```

To know which collection a document comes from, iterate over the hits instead. Each hit has a `collection` key with the real collection: when you search an alias, this is the timestamped collection behind it, use `CollectionAliasInterface::revertName()` to get `books` back:

```php
<?php
foreach ($result->getHits() as $hit) {
    echo $hit['collection'];        // e.g. books-2026-01-01-10-00-00
    echo $hit['document']['title'] ?? $hit['document']['name']; // The Typesense document (array)
}
```

See the [Typesense documentation](https://typesense.org/docs/30.2/api/federated-multi-search.html) for more details.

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

Typesense paginates the hits with the `page` and `per_page` parameters. Set them with the named arguments of `SearchQuery`:

```php
<?php
use Biblioverse\TypesenseBundle\Query\SearchQuery;

$results = $this->searchBooks->search(new SearchQuery(q: 'dune', queryBy: 'title', page: 2, perPage: 10));

echo $results->getFound();     // Number of hits of the search
echo $results->getPage();      // 2
echo $results->getPerPage();   // 10
echo $results->getTotalPage(); // Number of pages
```

With a multi search, each query is paginated on its own. Either give each query its own `page` and `perPage`, or use `MultiSearchQuery::page()` and `perPage()` to apply the same values to every query (they take precedence over the values of the queries):

```php
<?php
use Biblioverse\TypesenseBundle\Query\MultiSearchQuery;

// Different pagination per query
[$books, $authors] = $search->multiSearch(MultiSearchQuery::create()
    ->add((new SearchQuery(q: 'dune', queryBy: 'title', perPage: 10))->withCollection('books'))
    ->add((new SearchQuery(q: 'herbert', queryBy: 'name', perPage: 3))->withCollection('authors'))
);

// Same pagination for every query
[$books, $authors] = $search->multiSearch(MultiSearchQuery::create()
    ->add((new SearchQuery(q: 'dune', queryBy: 'title'))->withCollection('books'))
    ->add((new SearchQuery(q: 'herbert', queryBy: 'name'))->withCollection('authors'))
    ->page(2)
    ->perPage(10)
);
```

With a union search, `page()` and `perPage()` paginate the merged hits. To go through all the pages, change the page of the same `MultiSearchQuery`: it is immutable, so `page()` returns a new instance and the base query can be reused:

```php
<?php
$query = MultiSearchQuery::create()
    ->add((new SearchQuery(q: 'dune', queryBy: 'title'))->withCollection('books'))
    ->add((new SearchQuery(q: 'dune', queryBy: 'name'))->withCollection('authors'))
    ->perPage(10);

$page = 1;
do {
    $result = $search->union($query->page($page));
    foreach ($result as $entity) {
        // A Book or an Author entity
    }
} while (++$page <= ($result->getTotalPage() ?? 0));
```
