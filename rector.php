<?php

declare(strict_types=1);

use Rector\Configuration\RectorConfigBuilder;

/** @var RectorConfigBuilder $config */
$config = require __DIR__ . '/vendor/solidworx/platform/src/Tools/config/rector/default.php';

return $config
    ->withPaths([
        __DIR__ . '/src',
    ])
    ->withRootFiles();
