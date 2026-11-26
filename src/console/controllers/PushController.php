<?php

declare(strict_types=1);

namespace Portrino\CmsObserverClient\console\controllers;

use Craft;
use craft\console\Controller;
use Portrino\CmsObserverClient\services\CraftEnvironment;
use Portrino\CmsObserverClient\services\ObserverApiClient;
use Portrino\CmsObserverClient\services\ReportBuilder;
use yii\console\ExitCode;

/**
 * Pushes the site report to the CMS Observer, e.g. once a day by cron:
 * `php craft cms-observer-client/push`, `--dry-run` prints the report instead.
 */
class PushController extends Controller
{
    public $defaultAction = 'index';

    public bool $dryRun = false;

    public function options($actionID): array
    {
        return [...parent::options($actionID), 'dryRun'];
    }

    public function actionIndex(): int
    {
        $environment = new CraftEnvironment();
        $report = (new ReportBuilder())->build($environment->versions(), $environment->pluginInfo(), $environment->siteUrls());

        if ($this->dryRun) {
            $this->stdout(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);

            return ExitCode::OK;
        }

        try {
            (new ObserverApiClient(Craft::createGuzzleClient()))->pushReport($report);
        } catch (\RuntimeException $e) {
            $this->stderr($e->getMessage() . PHP_EOL);

            return ExitCode::UNSPECIFIED_ERROR;
        }
        $this->stdout('Report sent to the CMS Observer.' . PHP_EOL);

        return ExitCode::OK;
    }
}
