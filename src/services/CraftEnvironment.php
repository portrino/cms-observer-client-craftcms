<?php

declare(strict_types=1);

namespace Portrino\CmsObserverClient\services;

use craft\helpers\App;
use craft\models\Site;
use Portrino\CmsObserverClient\Plugin;

/**
 * Reads what the report needs from the running Craft installation.
 */
final class CraftEnvironment
{
    /**
     * @return array{coreVersion: string, phpVersion: string, dbVersion: string, dbPlatform: ?string, clientVersion: string, applicationContext: ?string}
     */
    public function versions(): array
    {
        $db = \Craft::$app->getDb();
        $dbVersion = $db->getSchema()->getServerVersion();

        return [
            'coreVersion' => \Craft::$app->getVersion(),
            'phpVersion' => App::phpVersion(),
            // keeps the "-MariaDB" marker, which the Observer reads when dbPlatform is missing
            'dbVersion' => $dbVersion !== '' ? $dbVersion : 'unknown',
            // endoflife.date product slugs
            'dbPlatform' => match (true) {
                $db->getIsMaria() => 'mariadb',
                $db->getIsMysql() => 'mysql',
                $db->getIsPgsql() => 'postgresql',
                default => null,
            },
            'clientVersion' => Plugin::getInstance()->getVersion(),
            'applicationContext' => \Craft::$app->env,
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function pluginInfo(): array
    {
        return \Craft::$app->getPlugins()->getAllPluginInfo();
    }

    /**
     * @return list<string|null>
     */
    public function siteUrls(): array
    {
        return array_values(array_map(static fn(Site $site): ?string => $site->getBaseUrl(), \Craft::$app->getSites()->getAllSites(true)));
    }
}
