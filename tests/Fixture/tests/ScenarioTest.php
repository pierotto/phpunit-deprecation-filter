<?php

declare(strict_types=1);

namespace App\Tests;

use Acme\Shared\Exporter;
use App\Report;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Symfony\Component\ErrorHandler\DebugClassLoader;
use Vendor\Database\QueryBuilder;
use Vendor\Paginator\Paginator;

/**
 * Run one by one by ThirdPartyDeprecationFilterTest.
 */
final class ScenarioTest extends TestCase
{
    protected function setUp(): void
    {
        $this->expectNotToPerformAssertions();
    }

    public function testOurDirectCall(): void
    {
        new Report()->callDirect();
    }

    public function testOurCallReportedFromHelper(): void
    {
        new Report()->callThroughHelper();
    }

    public function testThirdPartyCall(): void
    {
        new Paginator()->callDatabase();
    }

    #[RunInSeparateProcess]
    public function testThirdPartyCallInSeparateProcess(): void
    {
        new Paginator()->callDatabase();
    }

    public function testOwnPackageCall(): void
    {
        new Exporter()->export();
    }

    public function testDqlParsedByPaginator(): void
    {
        new Paginator()->runQuery('SELECT 1');
    }

    public function testThirdPartyCallBeforeOurs(): void
    {
        new Paginator()->callDatabase();
        new Report()->callThroughHelper();
    }

    public function testPhpDeprecationInThirdPartyCode(): void
    {
        new QueryBuilder()->oldPhp();
    }

    public function testOldClassLoadedByThirdParty(): void
    {
        new Paginator()->loadOldClass();
    }

    public function testOldClassLoadedByUs(): void
    {
        new Report()->loadOldClass();
    }

    public function testOldClassLoadedByThirdPartyThroughDebugClassLoader(): void
    {
        DebugClassLoader::enable();
        try {
            new Paginator()->loadOldClass();
        } finally {
            DebugClassLoader::disable();
        }
    }

    public function testOldClassLoadedByUsThroughDebugClassLoader(): void
    {
        DebugClassLoader::enable();
        try {
            new Report()->loadOldClass();
        } finally {
            DebugClassLoader::disable();
        }
    }
}
