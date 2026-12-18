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
- Any backward-incompatible change (public method signature, new method on an interface, removed option, raised minimum version of PHP or of a runtime dependency such as `typesense/typesense-php`) must have a `BREAKING CHANGE: <what changed>` footer in the commit body, so it is listed in the changelog:

  ```
  feat(client): expose Typesense 30 synonym and curation sets

  BREAKING CHANGE: getSynonymSets and getCurationSets added to ClientInterface
  ```
- Use `feat` (or `fix`) for a commit carrying a breaking change, even for a dependency bump, otherwise git-chglog drops it from the changelog.
- `SearchQuery` constructor arguments are documented as named-only, so inserting a new argument is not a breaking change.

## Types and rector

- PHPStan runs at the max level. Never loosen a type (`mixed`, plain `array`) to silence it; narrow untyped values from external code with a PHPDoc annotation (`/** @var array{items: list<array<string, mixed>>} $result */`) instead.
- PHP 8.3 is the minimum version. `rector.php` downgrades newer syntax to PHP 8.3 (`withDowngradeSets(php83: true)`). Keep the type as a PHPDoc hint (`/** @var string */`) when rector removes the native one, and run `just lint` before committing.

## Upgrading the minimum PHP version

Keep these in sync, in one `feat` commit with a `BREAKING CHANGE` footer:

1. `composer.json`: `"php": ">=8.x"`.
2. `.github/workflows/coding-standards.yaml`: drop the old versions from the matrix and move the `lowest` job to the new minimum.
3. `rector.php`: `withDowngradeSets(php8x: true)` to the new minimum. Check that the lowest allowed `rector/rector` supports that argument and raise its constraint if not.

Then, in a separate `chore(rector)` commit, raise `LevelSetList::UP_TO_PHP_8x` to the same version and apply it with `just rector`. Review the `src/` changes: `readonly` or typed constants on non-final classes break subclasses and need a `BREAKING CHANGE` footer.

## Checking lowest and highest dependencies

CI runs the suite with the highest and the lowest (`--prefer-lowest`) dependencies, and the lowest job also runs the rector dry-run. Before pushing a change to `composer.json` or `rector.php`, run both locally:

```
composer update --prefer-lowest --prefer-stable
composer init-db && composer test-rector && composer phpunit
composer update
just tests
```

Older rector versions may suggest changes the latest one does not (e.g. `#[\Override]`); apply them so both dry-runs pass.

## Releasing

Releases are prepared locally so the tagged commit contains its own changelog:

1. Be on an up-to-date `main` with a green CI.
2. Pick the version: while in 0.x, a release containing a `BREAKING CHANGE` bumps the minor version (`v0.1.0` → `v0.2.0`), otherwise the patch version.
3. Tag the current commit: `git tag -s vX.Y.Z -m vX.Y.Z` (do not push yet).
4. Generate the changelog: `go run github.com/git-chglog/git-chglog/cmd/git-chglog@latest > CHANGELOG.md`.
5. Commit it with a type excluded from the changelog: `git commit -m "chore: Release vX.Y.Z" CHANGELOG.md`.
6. Move the tag onto that commit: `git tag -f -s vX.Y.Z -m vX.Y.Z`.
7. Push `main` and the tag: `git push origin main vX.Y.Z`. The changelog workflow regenerates the same file on the tag and has nothing to commit.
