# phpunit-deprecation-filter

Public Composer package with a single PHPUnit deprecation filter. Behaviour and configuration are described in `README.md`: every change of them belongs there too.

## Rules

- The repository is public. Never mention the projects that use the package, their clients or their problems, in code, tests, commits, issues or PRs.
- An unclear case is reported. Never ignore a deprecation because its caller is unknown.
- Keep it one class with one setting, the list of own packages. No Symfony bundle, no other options.
- Check how PHPUnit and the libraries behave in `vendor/`, not from memory.
- The decision depends on the real stack, so every case is a scenario in `tests/Fixture` that the test runs in a PHPUnit process of its own. Break the part of the filter it covers and see the test fail.
- `tests/Fixture/phpunit.xml` and the example in `README.md` hold the same settings.

## Commands

CI runs the tests, PHPStan and the coding standard on every pull request, with the oldest and the newest supported PHPUnit. Run them locally before opening one; PHP runs in Docker only:

```bash
docker build -t phpunit-deprecation-filter-php .
docker run --rm -v "$PWD":/app phpunit-deprecation-filter-php composer update
docker run --rm -v "$PWD":/app phpunit-deprecation-filter-php composer test
docker run --rm -v "$PWD":/app phpunit-deprecation-filter-php composer phpstan
docker run --rm -v "$PWD":/app phpunit-deprecation-filter-php composer cs-fix
```

The tests must also pass on the oldest supported PHPUnit: `composer update --with phpunit/phpunit:13.3.0`.
