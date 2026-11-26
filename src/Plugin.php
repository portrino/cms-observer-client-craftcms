<?php

declare(strict_types=1);

namespace Portrino\CmsObserverClient;

use craft\base\Plugin as BasePlugin;

/**
 * Pushes the site's Craft CMS, PHP and database versions plus all plugins to a
 * CMS Observer: `php craft cms-observer-client/push` (see console\controllers\PushController).
 *
 * @method static Plugin getInstance()
 */
class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';
}
