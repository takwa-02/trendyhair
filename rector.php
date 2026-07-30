<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPrivateMethodRector;
use Rector\DeadCode\Rector\Property\RemoveUnusedPrivatePropertyRector;
use Rector\Php81\Rector\Property\ReadOnlyPropertyRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/app',
        __DIR__ . '/database',
        __DIR__ . '/routes',
    ])
    ->withSkip([
        __DIR__ . '/app/Helper/system.php',
        // Promoted/readonly properties change constructor signatures; opt in later
        // once the repository layer has been refactored.
        ReadOnlyPropertyRector::class,
        // These delete code that is currently only referenced from commented-out
        // blocks. Review manually before enabling.
        RemoveUnusedPrivateMethodRector::class,
        RemoveUnusedPrivatePropertyRector::class,
    ])
    // Matches the composer.json constraint (php ^8.2). Conservative on purpose:
    // no framework-wide rewrites while the codebase is untested.
    ->withPhpSets(php82: true)
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: false,
        privatization: false,
        naming: false,
    );
