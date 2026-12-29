<?php declare(strict_types=1);

use SanderMuller\PhpstanPreset\Preset;

// sandermuller/phpstan-preset configures the level, paths, extensions, rules and
// shared ignores. Add only your own settings, before build(). withPaths() replaces
// the preset's paths. See vendor/sandermuller/phpstan-preset/README.md.
return Preset::app()
    ->withParameters([
        // larastan reads the casts() methods of the models only with this on.
        'parseModelCastsMethod' => true,
        // The queue job rules of larastan, which are off by default.
        'checkBatchableJobChecksCancellation' => true,
        'checkBatchedJobIsBatchable' => true,
        'checkJobSerializesModels' => true,
        'checkUniqueJobUniqueFor' => true,
        'checkUniqueJobUniqueId' => true,
        'noBatchedUniqueJob' => true,
    ])
    ->build();
