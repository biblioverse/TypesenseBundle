# AGENTS.md

Symfony bundle integrating Typesense through `typesense/typesense-php`. Development runs in Docker; the `justfile` wraps `docker compose run php`.

## Commands

- `just install` — `composer install`
- `just tests` — php-cs-fixer (dry), phpstan, rector (dry), phpunit
- `just lint` — apply rector and php-cs-fixer, then run phpstan
- `composer init-db` — reset the test database before running phpunit

Tests needing a real Typesense server use `Tests\RealInstanceTrait` (`TYPESENSE_URL` and `TYPESENSE_API_KEY` from the `php` container) and are skipped without it. Create and delete your own collection in those tests.

## Commits and breaking changes

- Conventional commits: `type(scope): subject`. Only `feat` and `fix` appear in `CHANGELOG.md`, which `git-chglog` generates (`.chglog/`).
- Any backward-incompatible change (public method signature, new method on an interface, removed option, raised minimum version) must have a `BREAKING CHANGE: <what changed>` footer in the commit body, so it is listed in the changelog:

  ```
  feat(client): expose Typesense 30 synonym and curation sets

  BREAKING CHANGE: getSynonymSets and getCurationSets added to ClientInterface
  ```
- `SearchQuery` constructor arguments are documented as named-only, so inserting a new argument is not a breaking change.

## Types and rector

- PHPStan runs at the max level. Never loosen a type (`mixed`, plain `array`) to silence it; narrow untyped values from external code with a PHPDoc annotation (`/** @var array{items: list<array<string, mixed>>} $result */`) instead.
- `rector.php` downgrades syntax to PHP 8.1 (`withDowngradeSets(php81: true)`): typed class constants and other newer syntax are rewritten. Keep the type as a PHPDoc hint (`/** @var string */`) when rector removes the native one, and run `just lint` before committing.
