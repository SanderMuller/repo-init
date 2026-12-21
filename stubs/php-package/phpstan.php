<?php declare(strict_types=1);

use SanderMuller\PhpstanPreset\Preset;

// sandermuller/phpstan-preset configures the level, paths, extensions and shared
// ignores. Add only your own paths, ignores and parameters, and keep ->build() last.
// phpstan.neon.dist includes this file: PHPStan does not look for phpstan.php by
// itself. See vendor/sandermuller/phpstan-preset/README.md.
return Preset::package()
    ->build();
