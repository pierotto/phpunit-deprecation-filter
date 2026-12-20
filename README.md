# PHPUnit deprecation filter

Makes tests fail on a deprecated call in your own code and ignores the ones third-party packages make among themselves.

PHPUnit's `ignoreIndirectDeprecations` looks only at the direct caller. When you call a deprecated library method and the library reports it from a helper of its own, as Doctrine's QueryBuilder does, PHPUnit takes your call for a third-party one and hides it. This filter walks the stack to the first caller outside the package that reports the deprecation:

- your code or one of your own packages: reported
- a third-party package: ignored
- unclear: reported

## Installation

Requires PHP 8.5 and PHPUnit 13.3.

```bash
composer require --dev pierotto/phpunit-deprecation-filter
```

## Configuration

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         failOnDeprecation="true"
         displayDetailsOnTestsThatTriggerDeprecations="true">
    <php>
        <server name="DOCTRINE_DEPRECATIONS" value="trigger" force="true"/>
        <server name="DOCTRINE_DEPRECATIONS_DEDUPLICATION" value="0" force="true"/>
        <env name="DEPRECATION_FILTER_OWN_PACKAGES" value="acme/*"/>
    </php>
    <testsuites>
        <testsuite name="all">
            <directory>tests</directory>
        </testsuite>
    </testsuites>
    <source ignoreIndirectDeprecations="false" ignoreSuppressionOfDeprecations="true">
        <include>
            <directory>src</directory>
        </include>
        <deprecationTrigger>
            <function>trigger_deprecation</function>
            <method>Doctrine\Deprecations\Deprecation::trigger</method>
            <method>Doctrine\Deprecations\Deprecation::triggerIfCalledFromOutside</method>
        </deprecationTrigger>
        <deprecationFilters>
            <deprecationFilter className="Pierotto\PHPUnitDeprecationFilter\ThirdPartyDeprecationFilter"/>
        </deprecationFilters>
    </source>
</phpunit>
```

- `ignoreIndirectDeprecations` must be `false`, otherwise PHPUnit hides the calls this filter is meant to find.
- `ignoreSuppressionOfDeprecations` must be `true`, because Symfony and Doctrine trigger deprecations with `@`.
- `deprecationTrigger` makes PHPUnit point to the library instead of the function that triggers the error. Leave out what your project does not have installed.
- Without Doctrine, drop both `DOCTRINE_*` variables. With it, deduplication has to be off: Doctrine reports each deprecation once per process, so an ignored third-party call would hide yours. Write `0`, PHPUnit turns `false` into a boolean that Doctrine does not recognise.

### Own packages

`DEPRECATION_FILTER_OWN_PACKAGES` lists the installed packages to treat as your own code, separated by commas, with `*` as a wildcard: `acme/*, other/package`. Without it, only code outside the vendor directory is yours.

## Limitations

- Deprecated framework configuration is not reported, because the framework itself makes the deprecated call while it processes your configuration.
- Deprecated DQL is always reported, even when a library wrote the query. A query is parsed when it runs, often inside a paginator, so the stack does not show its author.
- A deprecated class is reported only when it is first loaded. If a third-party package loads it before you do, your use stays hidden.
- A package that Composer symlinks from a directory outside vendor counts as your own code.
