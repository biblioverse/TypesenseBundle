To use the Bundle, you can use the following command:

```bash
composer require "biblioverse/typesense-bundle"
```

The bundle supports `typesense/typesense-php` 5 and 6. Typesense 30 features (curation and synonym sets, the `curationTags` and `enableCurations` search parameters) require `typesense/typesense-php` 6 and a Typesense 30 server.

Note that as long as the repo is not ready, you will need to include the repository in your `composer.json`:

```json
{
  "repositories": [
    {
      "type": "vcs",
      "url": "https://github.com/biblioverse/TypesenseBundle"
    }
  ]
}
```
Then you will need to add the bundle to your `config/bundles.php`:

```php
<?php
$bundles = [
    // ...
    Biblioverse\TypesenseBundle::class => ['all' => true],
];
```

And finally, you will need to add the configuration to your `config/packages/biblioverse_typesense.yaml`:



```yaml
parameters:
  env(TYPESENSE_URL): 'http://typesense:8108'
  env(TYPESENSE_KEY): 'mykey'
biblioverse_typesense:
  typesense:
    uri: '%env(TYPESENSE_URL)%'
    key: '%env(TYPESENSE_KEY)%'

when@test:
  biblioverse_typesense:
    auto_update: false
```

This is the minimum configuration needed to use the bundle.

By setting `auto_update` to `false` on `test` environment, you make sure that typesense will not update your typesense document when you flush an entity.

# HTTP client and profiler

By default, the bundle uses the autowired PSR-18 client (`Psr\Http\Client\ClientInterface`). In debug mode, its Typesense requests appear in the "HTTP Client" panel of the Symfony profiler, mixed with the other HTTP calls of your application.

To use a dedicated client, set `http_client` to the service id of a Symfony HTTP client. With a scoped client, the profiler lists the Typesense requests under its name, and you can tune its options (timeouts, proxy, ...):

```yaml
framework:
  http_client:
    scoped_clients:
      typesense.client:
        base_uri: '%env(TYPESENSE_URL)%'

biblioverse_typesense:
  typesense:
    uri: '%env(TYPESENSE_URL)%'
    key: '%env(TYPESENSE_KEY)%'
    http_client: typesense.client
```
