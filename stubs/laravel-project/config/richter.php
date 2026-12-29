<?php declare(strict_types=1);

// sandermuller/richter fills every key that is absent here with its default. See
// vendor/sandermuller/richter/config/richter.php for all keys and what they do.
return [
    // The branch that pull requests target. A wrong base gives a wrong report.
    'default_base' => 'origin/main',

    'frontend' => [
        // The frontend source. Leave the list empty for an app without one.
        'roots' => ['resources/js'],
    ],

    'tests' => [
        // Dev packages that only tools outside the test process run. An update of
        // only these in composer.lock does not force the full test suite. Never
        // list a package that a test, a service provider or the framework can load:
        // richter then drops tests from the selection without a warning.
        'tooling_packages' => [
            'hihaho/rector-rules',
            'laravel/pint',
            'sandermuller/boost-skills',
            'sandermuller/laravel-fluent-validation-rector',
            'sandermuller/phpstan-php-config',
            'sandermuller/phpstan-preset',
            'sandermuller/rector-preset',
            'sandermuller/richter',
        ],
    ],
];
