# PHPUnit deprecation filter

Makes tests fail on a deprecated call in your own code and ignores the ones third-party packages make among themselves.

PHPUnit's `ignoreIndirectDeprecations` looks only at the direct caller. When you call a deprecated library method and the library reports it from a helper of its own, as Doctrine's QueryBuilder does, PHPUnit takes your call for a third-party one and hides it. This filter walks the stack to the first caller outside the package that reports the deprecation:

- your code or one of your own packages: reported
- a third-party package: ignored
- unclear: reported

Your Twig templates and Doctrine mappings make no call themselves, a library processes them. For these the filter looks at the file of the template or mapping instead of the caller: yours is reported, one from a third-party package is ignored.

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
- A Twig template that is not a file, such as one rendered from a string, is always reported.
- A deprecation that Twig reports while compiling your template is yours, even when an outdated third-party extension the template uses is to blame. The stack does not show which one it is.
- A third-party template that marks itself with `{% deprecated %}` is judged by the template that includes or extends it. Rendered from PHP, it is always reported, because the stack does not show reliably who chose it.
- An attribute mapping belongs to the entity class, even when the deprecated part comes from a third-party trait. An XML mapping belongs to its file, except for a deprecated default ID generator, which is judged by the entity class.
- Twig reports most deprecations while it compiles a template and Doctrine while it reads a mapping. When the test cache already holds the result, there is nothing to report.
