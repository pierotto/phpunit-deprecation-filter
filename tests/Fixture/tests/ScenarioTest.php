<?php

declare(strict_types=1);

namespace App\Tests;

use Acme\Shared\Entity\Article as OwnPackageArticle;
use Acme\Shared\Exporter;
use App\Entity\Article;
use App\Entity\Generated;
use App\PostgresOnDbal3;
use App\Report;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\Configuration;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use Doctrine\ORM\Mapping\Driver\XmlDriver;
use Doctrine\Persistence\Mapping\Driver\MappingDriver;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Symfony\Component\ErrorHandler\DebugClassLoader;
use Vendor\Blog\Entity\Article as ThirdPartyArticle;
use Vendor\Blog\Entity\Generated as ThirdPartyGenerated;
use Vendor\Blog\Model\Comment;
use Vendor\Database\QueryBuilder;
use Vendor\Paginator\Paginator;
use Vendor\Theme\Renderer;

/**
 * Run one by one by ThirdPartyDeprecationFilterTest.
 */
final class ScenarioTest extends TestCase
{
    private const string PROJECT = __DIR__ . '/..';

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

    public function testOurTemplate(): void
    {
        $this->render('filter.html.twig');
    }

    public function testOwnPackageTemplate(): void
    {
        $this->render('@Acme/filter.html.twig');
    }

    public function testOurTemplateInThirdPartyTag(): void
    {
        $this->render('filter_in_theme_tag.html.twig');
    }

    public function testOldNodeInOurTemplate(): void
    {
        $this->render('old_node.html.twig');
    }

    public function testStringTemplate(): void
    {
        new Renderer(self::PROJECT)->renderString("{{ 'a'|spaceless }}");
    }

    public function testOurRunningTemplate(): void
    {
        $this->render('function.html.twig');
    }

    public function testOurCachedTemplate(): void
    {
        $this->render('function.html.twig', true);
    }

    public function testPhpDeprecationInOurTemplate(): void
    {
        $this->render('php_function.html.twig');
    }

    public function testOurTemplateIncludesDeprecatedOne(): void
    {
        $this->render('include_deprecated.html.twig');
    }

    public function testDeprecatedTemplate(): void
    {
        $this->render('@Theme/deprecated.html.twig');
    }

    public function testOurEntity(): void
    {
        $this->loadMetadata(Article::class);
    }

    public function testOwnPackageEntity(): void
    {
        $this->loadMetadata(OwnPackageArticle::class);
    }

    public function testOurEntityIdGenerator(): void
    {
        $this->loadMetadata(Generated::class, connection: PostgresOnDbal3::class);
    }

    public function testOurXmlMapping(): void
    {
        $this->loadMetadata(Comment::class, new XmlDriver(self::PROJECT . '/config/doctrine'));
    }

    public function testThirdPartyTemplate(): void
    {
        $this->render('@Theme/filter.html.twig');
    }

    public function testThirdPartyTemplateInThirdPartyTag(): void
    {
        $this->render('@Theme/filter_in_theme_tag.html.twig');
    }

    public function testThirdPartyTagInOurTemplate(): void
    {
        $this->render('old_tag.html.twig');
    }

    public function testThirdPartyRunningTemplate(): void
    {
        $this->render('@Theme/function.html.twig');
    }

    public function testThirdPartyCachedTemplate(): void
    {
        $this->render('@Theme/function.html.twig', true);
    }

    public function testPhpDeprecationInThirdPartyCachedTemplate(): void
    {
        $this->render('@Theme/php_function.html.twig', true);
    }

    public function testThirdPartyTemplateIncludesDeprecatedOne(): void
    {
        $this->render('@Theme/include_deprecated.html.twig');
    }

    public function testThirdPartyEntity(): void
    {
        $this->loadMetadata(ThirdPartyArticle::class);
    }

    public function testThirdPartyEntityIdGenerator(): void
    {
        $this->loadMetadata(ThirdPartyGenerated::class, connection: PostgresOnDbal3::class);
    }

    public function testThirdPartyXmlMapping(): void
    {
        $this->loadMetadata(Comment::class, new XmlDriver(self::PROJECT . '/vendor/vendor/blog/config/doctrine'));
    }

    private function render(string $template, bool $cached = false): void
    {
        new Renderer(self::PROJECT, $cached)->render($template);
    }

    /**
     * @param class-string $class
     * @param class-string<Connection> $connection
     */
    private function loadMetadata(string $class, MappingDriver $driver = new AttributeDriver([]), string $connection = Connection::class): void
    {
        $configuration = new Configuration();
        $configuration->setMetadataDriverImpl($driver);
        $configuration->enableNativeLazyObjects(true);

        $parameters = ['driver' => 'pdo_sqlite', 'memory' => true, 'wrapperClass' => $connection];
        new EntityManager(DriverManager::getConnection($parameters), $configuration)->getClassMetadata($class);
    }
}
