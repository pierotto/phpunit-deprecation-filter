<?php

declare(strict_types=1);

namespace Pierotto\PHPUnitDeprecationFilter;

use Composer\Autoload\ClassLoader;
use PHPUnit\Event\Code\IssueTrigger\Code;
use PHPUnit\Event\Code\IssueTrigger\IssueTrigger;
use PHPUnit\Runner\DeprecationFilter;

/**
 * Ignores a deprecated call made by a third-party package. PHPUnit looks only at the direct caller,
 * so it takes our call for a third-party one whenever the library reports it from a helper of its own.
 */
final readonly class ThirdPartyDeprecationFilter implements DeprecationFilter
{
    private const string OWN_PACKAGES = 'DEPRECATION_FILTER_OWN_PACKAGES';

    private const string DQL_PARSER = '/doctrine/orm/src/Query/Parser.php';
    private const string COMPOSER = 'composer';

    /** They report, load or run the code of somebody else, so they never are the caller. */
    private const array INTERMEDIARIES = [
        self::COMPOSER,
        'doctrine/deprecations',
        'phpunit/phpunit',
        'symfony/deprecation-contracts',
        'symfony/error-handler',
    ];

    /** @var list<string> */
    private array $ownPackages;

    public function __construct()
    {
        $this->ownPackages = \array_map(\trim(...), \explode(',', (string) \getenv(self::OWN_PACKAGES)));
    }

    public function ignores(string $message, string $file, int $line, IssueTrigger $trigger): bool
    {
        if (!$trigger->isIndirect()) {
            return false;
        }

        // PHP itself reports this one, so the file it points to is the caller.
        if (Code::PHP->value === $trigger->calleeAsString()) {
            return !$this->isOwn($this->packageOf($file));
        }

        return $this->isCalledByThirdParty(\debug_backtrace(\DEBUG_BACKTRACE_IGNORE_ARGS));
    }

    /**
     * @param list<array{file?: string, ...}> $trace
     */
    private function isCalledByThirdParty(array $trace): bool
    {
        $reporter = null;
        foreach ($trace as $frame) {
            $file = $frame['file'] ?? '';
            if ('' === $file) {
                continue;
            }

            $package = $this->packageOf($file);
            if (\in_array($package, self::INTERMEDIARIES, true)) {
                continue;
            }
            // A query is parsed when somebody runs it, often a paginator, so the stack does not say who wrote the DQL.
            if ($this->isOwn($package) || \str_ends_with(\strtr($file, '\\', '/'), self::DQL_PARSER)) {
                return false;
            }

            $reporter ??= $package;
            if ($package !== $reporter) {
                return true;
            }
        }

        return false;
    }

    /**
     * Null for a file outside of vendor.
     */
    private function packageOf(string $file): ?string
    {
        foreach (\array_keys(ClassLoader::getRegisteredLoaders()) as $vendorDir) {
            if (!\str_starts_with($file, $vendorDir . \DIRECTORY_SEPARATOR)) {
                continue;
            }

            $path = \explode(\DIRECTORY_SEPARATOR, \substr($file, \strlen($vendorDir) + 1), 3);

            // Composer generates everything that is not inside a package: autoload.php, bin/*, composer/*.php.
            return 3 === \count($path) ? $path[0] . '/' . $path[1] : self::COMPOSER;
        }

        return null;
    }

    private function isOwn(?string $package): bool
    {
        return null === $package || \array_any($this->ownPackages, static fn (string $pattern): bool => \fnmatch($pattern, $package));
    }
}
