<?php declare(strict_types=1);

use SanderMuller\PhpstanPreset\Preset;

// sandermuller/phpstan-preset configures the level, paths, extensions and shared
// ignores. It also derives hihaho's routeFiles and routeBindingProviders from
// routes/ and app/Providers/, and writes the named-argument manifest that
// rector.php reads. Add only your own paths, ignores and parameters, and keep
// ->build() last. phpstan.neon.dist includes this file: PHPStan does not look for
// phpstan.php by itself. See vendor/sandermuller/phpstan-preset/README.md.
return Preset::app()
    // hihaho/phpstan-rules ships these two rule families off. A new app starts with
    // them on: a value that reaches a raw-HTML sink must be escaped, and a broad
    // catch must rethrow, report or read what it caught.
    ->withParameters([
        'unescapedHtml' => ['namespaces' => ['App']],
        'swallowedException' => ['namespaces' => ['App']],
    ])
    ->build();
