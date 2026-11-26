<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;

return (new Configuration())
    ->addPathToScan(__DIR__ . '/../src', isDev: false)
    ->addPathToScan(__DIR__ . '/../tests', isDev: true)
    // Craft's bootstrap loads the global Craft class, Composer can't autoload it
    ->ignoreUnknownClasses(['Craft']);
