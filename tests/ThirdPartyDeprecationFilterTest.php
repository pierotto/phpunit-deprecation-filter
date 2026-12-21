<?php

declare(strict_types=1);

namespace Pierotto\PHPUnitDeprecationFilter\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

/**
 * Runs PHPUnit on a project of its own, because the filter depends on the real stack and the real PHPUnit configuration.
 */
final class ThirdPartyDeprecationFilterTest extends TestCase
{
    private const string FILTERS = '~<deprecationFilters>.*</deprecationFilters>~s';
    private const string OWN_PACKAGES = '~<env name="DEPRECATION_FILTER_OWN_PACKAGES" value="[^"]*"/>~';
    private const string DEDUPLICATION = '~<server name="DOCTRINE_DEPRECATIONS_DEDUPLICATION"[^>]*/>~';

    private string $project;

    protected function setUp(): void
    {
        $this->project = \sys_get_temp_dir() . '/deprecation-filter-' . \bin2hex(\random_bytes(6));
        $filesystem = new Filesystem();
        $filesystem->mirror(__DIR__ . '/Fixture', $this->project);
        $filesystem->mirror(__DIR__ . '/../src', $this->project . '/vendor/pierotto/phpunit-deprecation-filter/src');
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->project);
    }

    #[DataProvider('provideReported')]
    public function testReports(string $scenario): void
    {
        $this->assertReported($scenario);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideReported(): iterable
    {
        yield 'our direct call' => ['testOurDirectCall'];
        yield 'our call the library reports from a helper' => ['testOurCallReportedFromHelper'];
        yield 'call from our own package' => ['testOwnPackageCall'];
        yield 'DQL parsed by a third-party paginator' => ['testDqlParsedByPaginator'];
        yield 'our call after the same one of a third party' => ['testThirdPartyCallBeforeOurs'];
        yield 'deprecated class we load' => ['testOldClassLoadedByUs'];
        yield 'deprecated class we load through DebugClassLoader' => ['testOldClassLoadedByUsThroughDebugClassLoader'];
        yield 'our template a third party renders' => ['testOurTemplate'];
        yield 'template of our own package' => ['testOwnPackageTemplate'];
        yield 'our template inside a third-party tag' => ['testOurTemplateInThirdPartyTag'];
        yield 'deprecated node in our template the message does not name' => ['testOldNodeInOurTemplate'];
        yield 'template without a file' => ['testStringTemplate'];
        yield 'call from our running template' => ['testOurRunningTemplate'];
        yield 'call from our cached template' => ['testOurCachedTemplate'];
        yield 'PHP deprecation in our template' => ['testPhpDeprecationInOurTemplate'];
        yield 'deprecated third-party template our template includes' => ['testOurTemplateIncludesDeprecatedOne'];
        yield 'deprecated third-party template rendered by a third party' => ['testDeprecatedTemplate'];
        yield 'mapping of our entity' => ['testOurEntity'];
        yield 'mapping of an entity of our own package' => ['testOwnPackageEntity'];
        yield 'ID generator of our entity' => ['testOurEntityIdGenerator'];
        yield 'our XML mapping of a third-party class' => ['testOurXmlMapping'];
    }

    #[DataProvider('provideIgnored')]
    public function testIgnores(string $scenario): void
    {
        $this->assertIgnored($scenario);

        $this->removeFromConfiguration(self::FILTERS);
        $this->assertReported($scenario);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideIgnored(): iterable
    {
        yield 'third party calling a third party' => ['testThirdPartyCall'];
        yield 'third party calling a third party in a separate process' => ['testThirdPartyCallInSeparateProcess'];
        yield 'PHP deprecation in third-party code' => ['testPhpDeprecationInThirdPartyCode'];
        yield 'deprecated class a third party loads' => ['testOldClassLoadedByThirdParty'];
        yield 'deprecated class a third party loads through DebugClassLoader' => ['testOldClassLoadedByThirdPartyThroughDebugClassLoader'];
        yield 'third-party template' => ['testThirdPartyTemplate'];
        yield 'third-party template inside a third-party tag' => ['testThirdPartyTemplateInThirdPartyTag'];
        yield 'deprecated call of a third-party tag in our template' => ['testThirdPartyTagInOurTemplate'];
        yield 'call from a running third-party template' => ['testThirdPartyRunningTemplate'];
        yield 'call from a cached third-party template' => ['testThirdPartyCachedTemplate'];
        yield 'PHP deprecation in a cached third-party template' => ['testPhpDeprecationInThirdPartyCachedTemplate'];
        yield 'deprecated template a third-party template includes' => ['testThirdPartyTemplateIncludesDeprecatedOne'];
        yield 'mapping of a third-party entity' => ['testThirdPartyEntity'];
        yield 'ID generator of a third-party entity' => ['testThirdPartyEntityIdGenerator'];
        yield 'third-party XML mapping' => ['testThirdPartyXmlMapping'];
    }

    public function testPackageIsThirdPartyUntilConfiguredAsOwn(): void
    {
        $this->removeFromConfiguration(self::OWN_PACKAGES);

        $this->assertIgnored('testOwnPackageCall');
        $this->assertReported('testOurCallReportedFromHelper');
    }

    public function testDoctrineDeduplicationHidesOurCall(): void
    {
        $this->removeFromConfiguration(self::DEDUPLICATION);

        $this->assertIgnored('testThirdPartyCallBeforeOurs');
    }

    public function testIgnoresThirdPartyCallWhenFilterItselfIsOwnPackage(): void
    {
        $this->configure('~acme/\*, other/\*~', 'pierotto/*');

        $this->assertIgnored('testThirdPartyCall');
    }

    public function testReportsWhenPhpunitCannotTellTheCaller(): void
    {
        $this->removeFromConfiguration('~<include>.*</include>~s');

        $this->assertReported('testThirdPartyCall');
    }

    #[DataProvider('provideDeprecationTriggers')]
    public function testDeprecationTriggerPointsToTheLibrary(string $scenario): void
    {
        self::assertStringContainsString('/vendor/vendor/database/src/QueryBuilder.php:', $this->runScenario($scenario)->getOutput());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideDeprecationTriggers(): iterable
    {
        yield 'trigger_deprecation' => ['testOurDirectCall'];
        yield 'Doctrine' => ['testOurCallReportedFromHelper'];
    }

    private function assertReported(string $scenario): void
    {
        $process = $this->runScenario($scenario);

        self::assertSame(1, $process->getExitCode(), $process->getOutput());
        self::assertStringContainsString('Tests: 1, Assertions: 0, Deprecations: 1.', $process->getOutput());
    }

    private function assertIgnored(string $scenario): void
    {
        $process = $this->runScenario($scenario);

        self::assertSame(0, $process->getExitCode(), $process->getOutput());
        self::assertStringContainsString('OK (1 test, 0 assertions)', $process->getOutput());
    }

    private function runScenario(string $scenario): Process
    {
        $process = new Process(
            [\PHP_BINARY, __DIR__ . '/../vendor/bin/phpunit', '--filter', '/::' . $scenario . '$/'],
            $this->project,
            ['DEPRECATION_FILTER_OWN_PACKAGES' => false],
        );
        $process->run();

        return $process;
    }

    private function removeFromConfiguration(string $pattern): void
    {
        $this->configure($pattern, '');
    }

    private function configure(string $pattern, string $replacement): void
    {
        $file = $this->project . '/phpunit.xml';
        $configuration = \preg_replace($pattern, $replacement, (string) \file_get_contents($file), -1, $count);

        self::assertSame(1, $count);
        \file_put_contents($file, $configuration);
    }
}
