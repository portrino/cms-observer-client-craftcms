<?php

declare(strict_types=1);

namespace Portrino\CmsObserverClient\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Portrino\CmsObserverClient\services\ReportBuilder;

final class ReportBuilderTest extends TestCase
{
    private const VERSIONS = ['coreVersion' => '5.12.4', 'phpVersion' => '8.4.1', 'dbVersion' => '10.11.9-MariaDB', 'dbPlatform' => 'mariadb', 'clientVersion' => '1.0.0', 'applicationContext' => 'production'];

    public function testReportsEveryPluginWithItsComposerName(): void
    {
        $report = (new ReportBuilder())->build(self::VERSIONS, [
            'seomatic' => ['name' => 'SEOmatic', 'version' => '5.1.24', 'isEnabled' => true, 'packageName' => 'nystudio107/craft-seomatic', 'licenseKey' => 'SECRET'],
            'formie' => ['name' => 'Formie', 'version' => '3.0.0', 'isEnabled' => false, 'packageName' => 'verbb/formie'],
        ], []);

        self::assertSame('5.12.4', $report['coreVersion']);
        self::assertSame([
            ['name' => 'seomatic', 'type' => 'plugin', 'title' => 'SEOmatic', 'version' => '5.1.24', 'active' => true, 'composerName' => 'nystudio107/craft-seomatic'],
            ['name' => 'formie', 'type' => 'plugin', 'title' => 'Formie', 'version' => '3.0.0', 'active' => false, 'composerName' => 'verbb/formie'],
        ], $report['packages']);
        self::assertStringNotContainsString('SECRET', json_encode($report, JSON_THROW_ON_ERROR));
    }

    public function testFallsBackForAnEmptyTitleOrVersion(): void
    {
        $report = (new ReportBuilder())->build(self::VERSIONS, ['_site' => ['name' => '', 'version' => '']], []);

        self::assertSame(['name' => '_site', 'type' => 'plugin', 'title' => '_site', 'version' => '0.0.0', 'active' => false, 'composerName' => null], $report['packages'][0]);
    }

    public function testReportsTheHostsOfAllSitesOnce(): void
    {
        $report = (new ReportBuilder())->build(self::VERSIONS, [], ['https://WWW.example.com/', 'https://www.example.com/de/', 'https://shop.example.com:8443', '/', null]);

        self::assertSame(['shop.example.com', 'www.example.com'], $report['domains']);
    }
}
