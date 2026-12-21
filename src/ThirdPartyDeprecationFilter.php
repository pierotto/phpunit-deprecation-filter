<?php

declare(strict_types=1);

namespace Pierotto\PHPUnitDeprecationFilter;

use Composer\Autoload\ClassLoader;
use Doctrine\Persistence\Mapping\AbstractClassMetadataFactory;
use Doctrine\Persistence\Mapping\ClassMetadata;
use Doctrine\Persistence\Mapping\Driver\FileDriver;
use Doctrine\Persistence\Mapping\Driver\MappingDriver;
use PHPUnit\Event\Code\IssueTrigger\Code;
use PHPUnit\Event\Code\IssueTrigger\IssueTrigger;
use PHPUnit\Runner\DeprecationFilter;
use Twig\Environment;
use Twig\Source;
use Twig\Template;

/**
 * Ignores a deprecated call made by a third-party package. PHPUnit looks only at the direct caller,
 * so it takes our call for a third-party one whenever the library reports it from a helper of its own.
 *
 * A template or a mapping makes no call, a library processes it. Its file then decides instead of the caller.
 *
 * @phpstan-type Frame array{function: string, file?: string, class?: string, object?: object, args?: list<mixed>, ...}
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

        $trace = \debug_backtrace(\DEBUG_BACKTRACE_PROVIDE_OBJECT);

        // PHP itself reports this one, so the file it points to is the caller.
        if (Code::PHP->value === $trigger->calleeAsString()) {
            $index = \array_find_key($trace, static fn (array $frame): bool => $file === ($frame['file'] ?? null));

            return !$this->isOwn($this->packageOf($this->templateFile($trace[($index ?? \count($trace)) + 1] ?? []) ?? $file));
        }

        $namedTemplate = $this->compiledTemplateNamedIn($message, $trace);
        if (null !== $namedTemplate) {
            return !$this->isOwn($this->packageOf($namedTemplate));
        }

        return $this->isCalledByThirdParty($trace);
    }

    /**
     * @param list<Frame> $trace
     */
    private function isCalledByThirdParty(array $trace): bool
    {
        $reporter = null;
        foreach ($trace as $index => $frame) {
            $processedFile = $this->compiledTemplate($frame)?->getPath() ?? $this->mappingFile($frame);
            if (null !== $processedFile) {
                return !$this->isOwn($this->packageOf($processedFile));
            }

            $file = $frame['file'] ?? '';
            if ('' === $file) {
                continue;
            }

            $template = $this->templateFile($trace[$index + 1] ?? []);
            $package = $this->packageOf($template ?? $file);
            if (\in_array($package, self::INTERMEDIARIES, true)) {
                continue;
            }
            // A query is parsed when somebody runs it, often a paginator, so the stack does not say who wrote the DQL.
            if ($this->isOwn($package) || \str_ends_with(\strtr($file, '\\', '/'), self::DQL_PARSER)) {
                return false;
            }
            if (null === $reporter && null !== $template) {
                return $this->isUsedByThirdPartyTemplate($template, \array_slice($trace, $index + 1));
            }

            $reporter ??= $package;
            if ($package !== $reporter) {
                return true;
            }
        }

        return false;
    }

    /**
     * For a template that marks itself with the "deprecated" tag. Twig renders it, so only a template can be seen using it.
     *
     * @param list<Frame> $trace
     */
    private function isUsedByThirdPartyTemplate(string $deprecatedTemplate, array $trace): bool
    {
        foreach ($trace as $frame) {
            $template = $this->templateFile($frame);
            if (null !== $template && $template !== $deprecatedTemplate) {
                return !$this->isOwn($this->packageOf($template));
            }
        }

        return false;
    }

    /**
     * A third-party tag parses its content itself, so its package is on the stack before the template is.
     *
     * @param list<Frame> $trace
     */
    private function compiledTemplateNamedIn(string $message, array $trace): ?string
    {
        foreach ($trace as $frame) {
            $source = $this->compiledTemplate($frame);
            if (null !== $source) {
                $isNamed = \array_any(
                    [$source->getPath(), $source->getName()],
                    static fn (string $name): bool => '' !== $name && \str_contains($message, $name),
                );

                return $isNamed ? $source->getPath() : null;
            }
        }

        return null;
    }

    /**
     * @param Frame $frame
     */
    private function compiledTemplate(array $frame): ?Source
    {
        if (!($frame['object'] ?? null) instanceof Environment) {
            return null;
        }

        $subject = $frame['args'][0] ?? null;

        return $subject instanceof Source ? $subject : null;
    }

    /**
     * The template whose compiled code the frame runs. The compiled code itself is in a cache or in eval().
     *
     * @param array{}|Frame $frame
     */
    private function templateFile(array $frame): ?string
    {
        $template = $frame['object'] ?? null;

        // @phpstan-ignore instanceof.internalClass, classConstant.internalClass, method.internalClass (nothing public leads from the stack to the template)
        return $template instanceof Template && Template::class !== ($frame['class'] ?? null) ? $template->getSourceContext()->getPath() : null;
    }

    /**
     * The file with the mapping that Doctrine is loading in the frame, empty when unknown.
     *
     * @param Frame $frame
     */
    private function mappingFile(array $frame): ?string
    {
        $loader = $frame['object'] ?? null;
        $subject = $frame['args'][0] ?? null;
        if ($loader instanceof MappingDriver && 'loadMetadataForClass' === $frame['function'] && \is_string($subject)) {
            $class = $subject;
        } elseif ($loader instanceof AbstractClassMetadataFactory && 'doLoadMetadata' === $frame['function'] && $subject instanceof ClassMetadata) {
            $class = $subject->getName();
        } else {
            return null;
        }

        if ($loader instanceof FileDriver && $loader->getLocator()->fileExists($class)) {
            return (string) \realpath($loader->getLocator()->findMappingFile($class));
        }

        return \class_exists($class) ? (string) new \ReflectionClass($class)->getFileName() : '';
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
