# PHPStan config

`sandermuller/phpstan-preset` holds the canonical PHPStan config. Each repo has a `phpstan.neon.dist` that loads `phpstan.php`, and `phpstan.php` calls the preset. Bootstrap writes both files. Audit checks for them. Upgrade treats them as `notify-only`, because the user owns them after bootstrap.

## The preset

`phpstan.neon.dist` is the same in every category, because PHPStan reads only NEON files:

```neon
includes:
    - phpstan.php
```

`phpstan.php` names the profile and always ends with `->build()`:

```php
<?php declare(strict_types=1);

use SanderMuller\PhpstanPreset\Preset;

return Preset::package()
    ->build();
```

| Category | Profile | Paths (each one that exists) |
|---|---|---|
| `laravel-project` | `Preset::app()` | `.config`, `app`, `bootstrap`, `config`, `database`, `routes`, `tests` |
| every package category | `Preset::package()` | `src`, `tests`, `workbench` |

The preset has no special profile for `phpstan-extension`, `rector-extension` or `composer-plugin`. A package that keeps broken code as test fixtures adds `withExcludePaths()`.

**Constraint: `^2.4.3`.** The major and minor follow PHPStan: 2.4.x requires `phpstan/phpstan: ~2.4.0`. `composer update` therefore moves both together. A patch release can add a default, so it can report new errors.

**What it requires.** The preset brings PHPStan and eight other packages. A repo on the preset does not list these nine itself, unless it pins a narrower version on purpose. The one exception is `phpstan/phpstan` in the `require` of a `phpstan-extension`. The list is in `shared-dev-deps.md` "PHPStan preset dep".

**What it only detects.** `larastan/larastan` or `calebdw/phpstan-laravel`, `symplify/phpstan-rules` and `hihaho/phpstan-rules` stay in the repo's own `require-dev`.

**`phpstan/extension-installer` must be `true` in `config.allow-plugins`.** The preset throws without it.

What it sets is in `vendor/sandermuller/phpstan-preset/README.md`. Do not repeat a default in `phpstan.php`.

### Project settings in `phpstan.php`

Write a call that takes a list with one item per line. Add a one-line comment to each ignore that says why it is there.

- `withPaths([...])` replaces the default paths, so a folder that a later version of the preset adds is missed. `withAdditionalPaths([...])` adds to them. `withExcludePaths([...])` adds an exclude.
- `withParameters([...])` appends to a list and merges a map. Pass `replace: true` to replace the value.
- `withIncludes([...])` adds a NEON file, for example an extra baseline. The preset includes `phpstan-baseline.neon` itself when the file exists.
- `withIgnoredError(identifier: ..., paths: [...])` adds an ignore.
- `withoutRules([...])` and `withoutIncludes([...])` remove a default. Each one throws when nothing matches.

`hihaho/phpstan-rules` has opt-in presets. Add one with `withIncludes()` only when its condition holds:

| File in `vendor/hihaho/phpstan-rules/presets/` | Condition |
|---|---|
| `artisan-pending-command.neon` | PHPStan analyses the tests, and they call `artisan()` |
| `final-class-mocks.neon` | the test run turns on `BypassFinals`; `dg/bypass-finals` in the lock file is not enough |
| `disallowed-file-responses.neon` | the app runs on Vapor or Lambda; set `fileResponsePaths` too |
| `disallowed-str-limit.neon` | the user asks for it |

### Move to the preset

For a repo that does not use the preset. Ask first and show the diff.

**When the user declines**, do not install the preset. Add each MISSING one of the nine packages (`tomasvotruba/type-coverage` at `^2.3`), but leave out `phpstan/phpstan` when another package already brings it, and `phpstan/phpstan-mockery` when the repo does not have `mockery/mockery`. The repo keeps its own config. A repo without any config gets a `phpstan.neon.dist` with the content of "Hand-written config" below, plus what "Per-category overrides in a hand-written config" lists for the category.

A repo without any PHPStan config takes both stubs. Skip steps 2, 5, 6 and 7 then.

1. **Check the start position.** `require.php` is `^8.4` or higher, `rector/type-perfect` is gone, and `phpstan/extension-installer` is `true` in `config.allow-plugins`. A `false` is an explicit denial: ask before you change it.
2. **Measure before** you change a dependency. In an upgrade, do it before the batch of MISSING dev deps. Write these to a temporary folder outside the repo: `vendor/bin/phpstan dump-parameters --json` and `PAO_DISABLE=1 vendor/bin/phpstan analyse --error-format=json`. An agent needs `PAO_DISABLE=1`, because `laravel/pao` replaces the PHPStan JSON with its own shorter format. Also list the `includes:`, `rules:` and `services:` of the old config by hand, because `dump-parameters` does not show them in full.
3. **Change the dependencies in one resolution.** Run `composer remove --dev --no-update` for each of the nine packages that `require-dev` lists. Then run `composer require --dev "sandermuller/phpstan-preset:^2.4.3"`. In the same command, name each of these that is locked at a version the preset conflicts with: `symplify/phpstan-rules` below 14.19, `hihaho/phpstan-rules` below 4.2 (raise it to `^4.4`), `larastan/larastan` below 3.4 (for a `laravel-project` below 3.12, because its stub turns on the queue rules) and `mockery/mockery` below 1.6.13. When another locked package blocks the command, run it again with `-W -m`. When that fails too, see `composer-failure-modes.md` "`-W` fails on locked packages".
4. **Write the two files** from the stub. When the repo tracks a `phpstan.neon`, first run `git mv phpstan.neon phpstan.neon.dist`. PHPStan reads `phpstan.neon` first and ignores the `.dist` file next to it. When both are tracked, `phpstan.neon` is the live config: show the user what only the `.dist` file has, then add `-f`.

   In a repo with both `nesbot/carbon` and `hihaho/phpstan-rules`, check Carbon's strict mode. The preset includes `carbon-strict-mode.neon`, which types `create()`, `createFromFormat()` and their variants as never null. That is wrong when strict mode is off. Search for `useStrictMode(false)`, `strictMode` set to `false`, and a Carbon subclass that sets `$createFromFormatFunction` or overrides one of those methods. On a hit, add `->withoutIncludes(['vendor/hihaho/phpstan-rules/presets/carbon-strict-mode.neon'])`.
5. **Carry over what the project owns:** a lower level, extra paths and excludes, ignores, baselines, stub files, services, `stubbedMethods`, `outlierTables`, `traitRequiresInterface`, stricter or looser cognitive limits, and coverage exceptions. Drop a setting that equals a preset default. Also drop `type_coverage.declare` and `type_perfect.null_over_false`: they do nothing in the current type-coverage. Do not carry over a `type_coverage.constant` below 100: every repo on the preset has PHP `^8.4`, so each class constant can have a native type. Handle the constants without a type as in step 8.
6. **Delete local copies of extensions** that `hihaho/phpstan-rules` 4.4 ships, only when their content matches: a return-type extension for the `str()` helper, and one for Carbon's strict mode. Remove their `services:` entries too.
7. **Measure after** and compare. Every parameter that changed needs a reason. Check the includes, rules and services against the list from step 2.
8. **Handle new findings per rule.** Show the user the count per identifier. A finding can be a real defect: an unlocked Livewire id, for example, can be a security problem. Put the rest in a separate baseline (`vendor/bin/phpstan analyse --generate-baseline=phpstan-baseline-preset.neon`), add that file through `withIncludes()`, and name the rules that need a follow-up. Do not append to an existing baseline by hand: one that holds `ignoreErrors: []` breaks. Do not fix findings in this pass.
9. **Update what names the old file:** path filters and cache keys in the workflows, `.gitattributes` (`export-ignore` for `phpstan.php` and for each new baseline) and `.lpv`. The shared `phpstan.yml` stub has `phpstan.php` in its cache key; its `**.php` path filter already matches the file.
10. Run Pint, and run PHPStan once more.

### Clean up a repo on the preset

For the audit findings on a repo that already uses the preset. Show the diff first.

- **A tracked `phpstan.neon` next to `phpstan.neon.dist`**: PHPStan reads only the first. Move the project settings that it holds to `phpstan.php`, then `git rm phpstan.neon`. Handle new findings as in step 8.
- **No `->build()` at the end, or a repeated preset default**: fix `phpstan.php`.
- **A direct `require-dev` entry for one of the nine packages**: `composer remove --dev` it, unless the repo pins it on purpose. Never remove `phpstan/phpstan` from the `require` of a `phpstan-extension`.
- **The cache key in `phpstan.yml` does not name `phpstan.php`**: add it, as in the shared stub. Skip this when `restore-keys` has a last entry without a hash: PHPStan then checks the config itself.

## Hand-written config

For a repo that does not use the preset. The preset sets the same values, so the reasons in the sections below hold for both.

```neon
includes:
    - phpstan-baseline.neon
    - phar://phpstan.phar/conf/bleedingEdge.neon
    - vendor/spaze/phpstan-disallowed-calls/disallowed-dangerous-calls.neon
    - vendor/spaze/phpstan-disallowed-calls/disallowed-execution-calls.neon
    - vendor/spaze/phpstan-disallowed-calls/disallowed-insecure-calls.neon

rules:
    - Symplify\PHPStanRules\Rules\StringFileAbsolutePathExistsRule
    - Symplify\PHPStanRules\Rules\Complexity\NoArrayMapWithArrayCallableRule
    - Symplify\PHPStanRules\Rules\Complexity\ForbiddenArrayMethodCallRule
    - Symplify\PHPStanRules\Rules\ForbiddenMultipleClassLikeInOneFileRule
    - Symplify\PHPStanRules\Rules\NoDynamicNameRule
    - Symplify\PHPStanRules\Rules\NoGlobalConstRule
    - Symplify\PHPStanRules\Rules\PreventParentMethodVisibilityOverrideRule
    - Symplify\PHPStanRules\Rules\Enum\RequireUniqueEnumConstantRule
    - Symplify\PHPStanRules\Rules\UppercaseConstantRule
    - Symplify\PHPStanRules\Rules\PHPUnit\PublicStaticDataProviderRule
    - Symplify\PHPStanRules\Rules\Explicit\NoMissingVariableDimFetchRule

parameters:
    tmpDir: .cache/phpstan

    # symplify/phpstan-rules turns these rule sets on by default.
    symplify:
        naming: false
        complexity: false
        configurable: false
        static: false
        modern: false
        symfony: false
        symfonyConfig: false
        doctrine: false
        collections: false
        phpunit: false

    level: max
    strictRules:
        allRules: true
    editorUrl: 'phpstorm://open?file=%%file%%&line=%%line%%'

    type_coverage:
        return: 100
        param: 100
        property: 100
        constant: 100

    type_perfect:
        null_over_false: true
        narrow_return: true

    cognitive_complexity:
        class: 80
        function: 20

    # Off at every level, and phpstan-strict-rules does not set them.
    checkTooWideReturnTypesInProtectedAndPublicMethods: true
    checkTooWideParameterOutInProtectedAndPublicMethods: true
    checkTooWideThrowTypesInProtectedAndPublicMethods: true
    reportAlwaysTrueInLastCondition: true
    reportAnyTypeWideningInVarTag: true

    treatPhpDocTypesAsCertain: false

    ignoreErrors:
        -
            identifier: trait.unused
            reportUnmatched: false
        # Pest's expectation API is @internal but is the intended public surface.
        -
            identifier: method.internalClass
            paths:
                - tests/*
            reportUnmatched: false
        # NoDynamicNameRule fires on the dynamic dispatch test helpers use.
        # hihaho/phpstan.neon scopes the same identifier out of tests/.
        -
            identifier: symplify.noDynamicName
            paths:
                - tests/*
            reportUnmatched: false
```

## Symplify rules — opt-in, registered by hand

From 14.17.0, `symplify/phpstan-rules` loads all its rule sets through
`phpstan/extension-installer`: naming, complexity, configurable, static,
symfony, symfonyConfig, doctrine and phpunit are on by default, switched by
`parameters.symplify.*`. Traced in the installed package, 14.17.0
(`config/phpstan-extensions.neon`). With the sets on, a plain `abstract class
Base` already fails (`symplify.explicitAbstractPrefixName`).

14.19.0 adds two more default-on sets: `modern` (`ForbiddenTraitRule`,
`ForbiddenExtendOfNonAbstractClassRule`, `NoReferenceRule`, `NoDynamicNameRule`,
`ForeachCeptionRule`) and `collections` (Doctrine collection docblock rules).
`ForbiddenTraitRule` reports every trait declaration. Traced in 14.19.0 and
14.19.3 (`config/modern-rules.neon`, `config/collection-rules.neon`).

So the preset, like the hand-written config, sets all ten to `false`. The
`rules:` block is the whole of what the canon enables. Older versions do not
know these keys: the 14.15.3 schema has only `mocks`, `ctor` and the three
return-type switches, and 14.17/14.18 do not know `modern` or `collections`,
so PHPStan rejects the config. The floor is therefore `^14.19` (see
`shared-dev-deps.md` "Symplify formatter dep"). 14.19 requires
`phpstan/phpstan: ^2.3`, so it also sets the effective PHPStan floor.

Provenance: the list is `hihaho/phpstan.neon`'s, which a large application
converged on. It is NOT the reference-app intersection — `mijntp` registers no
Symplify rule at all — and it is not the package's own grouping. Changing it is a
policy decision, not drift.

`PublicStaticDataProviderRule` matches PHPUnit data-provider methods only. It is
harmless on a Pest repo (it matches nothing), so every category carries the same
list.

## PHP version — derived, never declared

No config sets `phpVersion:`. PHPStan 2's `ComposerPhpVersionFactory` reads the
project `composer.json` `require.php` constraint and derives the min/max version
range from it whenever `phpVersion` is null (the default). `require.php` is
therefore the single source of truth, and a declared `phpVersion` can only drift
from it.

Two limits worth knowing, traced in `phpstan.phar/conf/parametersSchema.neon`
(PHPStan 2.4.1): `phpVersion` accepts an int or a `{min, max}` structure, and
its accepted range tops out at `80699`, so PHP 8.6 can be expressed.

Version-specific analysis is therefore a property of the floor, and the floors
are in `version-defaults.md`: `^8.6` for `laravel-project`, `^8.4` for every
package category.

## Per-category overrides in a hand-written config

| Category | `paths:` | Extra `includes:` |
|---|---|---|
| `laravel-project` | `[app, routes, config, database, tests]` | `vendor/hihaho/phpstan-rules/named-argument-manifest.neon` only. Never `extension.neon`: `phpstan/extension-installer` loads it through the package's `extra.phpstan.includes`, so an explicit include loads it twice and PHPStan stops |
| `laravel-package` | `[src, tests, workbench]` | (Larastan auto-included via `phpstan/extension-installer`) |
| `php-package` | `[src, tests]` | (no Laravel-specific includes) |
| `composer-plugin` | `[src, tests]` | (none) |
| `phpstan-extension` | `[src, tests]` | the package's own `extension.neon` (already in `extra.phpstan.includes` of composer.json) |
| `rector-extension` | `[src, tests]` | (none) |

A hand-written `laravel-project` config additionally carries four larastan parameters that exist only
when larastan is installed — `noEnvCallsOutsideOfConfig: true`,
`checkModelProperties: true`, `checkModelAppends: true`,
`checkOctaneCompatibility: false` — plus `excludePaths: [bootstrap/cache, .cache]`.
All six are set the same way in `hihaho/phpstan.neon` and `mijntp/phpstan.neon`.

`laravel-project` also sets `checkConfigTypes: true`. Larastan then reads
`config()` types from `config/*.php` instead of `mixed`. `configDirectories:
[config]` is not needed: with no directories set, larastan falls back to
`config_path()` (`ConfigParser::getConfigPaths()`, traced in 3.10.0 and
3.13.1). `configDirectories` without `checkConfigTypes` does nothing. In
`hihaho/phpstan.neon` the check found `env()` integers and booleans that arrive
as strings in typed parameters; the fix is a cast in the config file, for
example `(int) (env('X') ?: 60)`. The type is the literal value in the file, so a
`config()->set()` in a test does not change it: keep a guard on a value that
tests override, even when PHPStan calls it unnecessary. Package categories do not set it: how
larastan reads a Testbench package's config is not traced.

## `hihaho/phpstan-rules` (laravel-project)

`laravel-project` always carries `hihaho/phpstan-rules` and
`sandermuller/laravel-fluent-validation-phpstan`. `phpstan/extension-installer`
loads both. The fluent-validation extension needs no configuration. The hihaho
rules below do nothing until a config names the namespaces or files.

`Preset::app()` sets them. It takes `routeFiles` from `routes/**/*.php` (not
`console.php` or `channels.php`) and `routeBindingProviders` from
`app/Providers/*.php`. It writes the manifest when `hihaho/rector-rules` is
installed. An app adds only what lies outside those folders, for example a route
file elsewhere. `routeFiles` needs absolute paths: `__DIR__ . '/modules/x/routes.php'`.

A hand-written config sets them itself:

| Parameter | Value | What it turns on |
|---|---|---|
| `unescapedHtml.namespaces` | `[App]` | A value that reaches a raw-HTML sink (a `spatie/laravel-html` content argument, a Nova `->asHtml()` closure) must be escaped or `Htmlable` |
| `swallowedException.namespaces` | `[App]` | A catch of `Throwable` or `Exception` must rethrow, report or read what it caught |
| `routeBindingProviders` | `[App\Providers\AppServiceProvider]` | Types `$this->route('x')` from `Route::model()` / `Route::bind()` in these providers |
| `routeFiles` | `[routes/web.php]` | Types `$this->route('x')` from controller type-hints in these route files. Add each route file the app loads |
| `namedArgumentManifest` | namespaces `App`, `Database\Factories`, `Tests`; `outputPath: .config/named-arguments-manifest.json` | Writes the manifest that `NamedArgumentFromManifestRector` reads. Needs the `named-argument-manifest.neon` include. See `rector-config.md` "The named-argument manifest" |

List every provider that binds a route model and every route file the app loads.
The paths in `routeFiles` are relative to the directory PHPStan runs in; a path
that is not a file is skipped.

Rules that are on with the package defaults: `noUnsafeRequestData` (namespace
`App`, minus `App\Providers` and `App\Http\Responses`),
`unvalidatedFormRequestField`, `positionalFlagArgument` and the Eloquent `$with`
rule. `Preset::app()` also sets `unlockedLivewireIdProperty` when Livewire is
installed. `stubbedMethods`, `traitRequiresInterface`, `outlierTables` and
`inheritableSettings` are project-specific and stay out of the stub. `mijntp` sets `stubbedMethods` for its Faker provider.

When the rules are turned on in an existing app, put the findings in a separate
baseline file (`mijntp` uses `phpstan-baseline-hihaho-rules.neon`), per "Baseline"
below.

## `calebdw/phpstan-laravel` in place of larastan

`calebdw/phpstan-laravel` started as a fork of larastan and does the same job.
`hihaho` and `mijntp` run it. A Laravel-aware repo has exactly one of the two, and
both are canonical. Bootstrap installs `larastan/larastan`. Keep the package a repo
has, and swap it only when the user asks. With both installed, PHPStan does not
start: larastan 3.16.0 next to phpstan-laravel 1.14.1 stops with
`Undefined constant "Larastan\Larastan\LARAVEL_VERSION"`.

`phpstan/extension-installer` loads it, as it does larastan. It needs PHP `^8.3`
and Laravel 12.67 or 13.38 and later (1.14.1), so a package that tests its lowest
supported versions cannot test an older Laravel with it installed.

Its parameters sit under `laravel:`. The larastan names do not exist there, and
PHPStan stops with `Unexpected item`. The preset detects the installed package and
sets the right names for its own parameters. The `laravel-project` stub adds larastan
parameters itself: remove `parseModelCastsMethod`, and use the names in
`package-setup.md` "Queue rules" for the rest. In a hand-written config the larastan
block becomes:

```neon
parameters:
    laravel:
        modelPropertyType: true
        rules:
            envCallOutsideConfig: true
            modelAppends: true
            octaneCompatibility: false
```

| larastan | phpstan-laravel |
|---|---|
| `noEnvCallsOutsideOfConfig: true` | `laravel.rules.envCallOutsideConfig: true` (the default) |
| `checkModelProperties: true` | `laravel.modelPropertyType: true` |
| `checkModelAppends: true` | `laravel.rules.modelAppends: true` (the default) |
| `checkOctaneCompatibility: false` | `laravel.rules.octaneCompatibility: false` (the default) |
| `checkConfigTypes: true` | no key: always on |

A missing key is drift only when its default differs from the value above, so only
`modelPropertyType` is. The package stubs set no larastan parameter and need no
change.

For a swap, follow the package's own guide,
<https://phpstan-laravel.dev/latest/migrating-from-larastan/>. It also renames the error
identifiers (`larastan.*` becomes `laravel.*`), which changes baselines and inline
ignores.

## `larastan` vs `phpstan/phpstan` exclusivity

`larastan/larastan` and `calebdw/phpstan-laravel` both require `phpstan/phpstan` transitively. Categories use exactly one of the three:

- Laravel-aware (laravel-project, laravel-package, Laravel-aware phpstan-extension) → `larastan/larastan` or `calebdw/phpstan-laravel` only.
- Framework-agnostic (php-package, framework-agnostic phpstan-extension, rector-extension) → `phpstan/phpstan` only.

Phase files spell this out — never `composer require` two of them in the same call. A framework-agnostic repo on the preset lists none of the three: the preset brings `phpstan/phpstan`.

## Why these parameters

- `level: max` — strictest type-checking.
- `bleedingEdge` — opt into upcoming-default behaviour.
- `strictRules.allRules: true` — enables all strict-rules extension checks.
- `type_coverage` at 100% everywhere, constants included. Both reference apps run `constant: 100`; the earlier `constant: 0` in this canon was looser than either of them. No `declare` key: it does nothing from type-coverage 2.4.1, and Pint's `declare_strict_types` rule enforces `declare(strict_types=1)` instead.
- `type_perfect` — `null_over_false` and `narrow_return`. `narrow_param` is off on purpose, as in the preset since 2.4.6. `no_mixed` stays OFF: it rejects every `mixed`, including the ones a framework or PSR interface forces on an implementer, which is the workability line. Both reference apps run the narrowing flags off, but they are large legacy codebases; a repo starting clean holds the stricter line.
- `checkTooWideReturnTypesInProtectedAndPublicMethods`, `checkTooWideParameterOutInProtectedAndPublicMethods`, `checkTooWideThrowTypesInProtectedAndPublicMethods`, `reportAlwaysTrueInLastCondition`, `reportAnyTypeWideningInVarTag` — PHPStan sets all five `false` in `conf/config.neon`, no level turns them on, and `phpstan-strict-rules` does not set them (traced in PHPStan 2.3.3 and strict-rules `rules.neon`). All five are in the schema from PHPStan 2.2.0. `hihaho/phpstan.neon` turned them on in Oct 2026; the too-wide-return check found 0 hits there, so it is cheap to start with. `reportMaybesInPropertyPhpDocTypes` is not listed: `phpstan-strict-rules` already sets it `true`.
- `type_perfect.narrow_return` — PHPStan 2.3.2 crashes in this rule on `return once(fn ...)`. The fix (phpstan/phpstan-src#6852) shipped in 2.3.3. If a repo resolves a version below 2.3.3, run `composer update phpstan/phpstan`; do not turn the flag off.
- `cognitive_complexity` — defaults are loose (`class: 80, function: 20`); tighten per repo as the codebase tolerates.
- `spaze/phpstan-disallowed-calls` includes — bans debug helpers, exec-family functions, weak hash functions etc. by default. Phase file calls out per-file exceptions.

## What the config doesn't include

- `services:` — only for `phpstan-extension` category; the package's own `extension.neon` (linked via `extra.phpstan.includes`) holds those.
- `parametersSchema:` — same.

## Container cache — no prune script

PHPStan compiles a DI container into `.cache/phpstan/cache/nette.configurator/`
for each distinct config and environment, and Rector adds its own there (see
`rector-config.md`). The canon ships no prune script, because PHPStan cleans the
directory itself. From 2.0.0, `phpstan analyse` writes `container.journal` and
deletes each container that no run used in the last 7 days. From 2.3.3, a
container that another process has not journaled yet is deleted only when its
file is 7 days old (phpstan-src #6797). Rector does not journal, so PHPStan
deletes a Rector container when its file is 7 days old, and Rector compiles a
new one. Traced in `src/DependencyInjection/Configurator.php` (2.0.0 and 2.3.3)
and `src/Command/AnalyseCommand.php`.

2.3.3 also drops the restart ini path, which has a random name for each run,
from the container key (phpstan-src `a51e744132`). Each config change still
compiles a new container, so a repo keeps the containers of one week.

## Probed and rejected

`hihaho/phpstan.neon` measured these in Oct 2026 and left them off. Do not add
them to the canon, and do not report their absence as drift:

- `checkMissingCallableSignature` — about 174 hits, mostly middleware `$next` and factory closures.
- `checkUninitializedProperties` — Livewire properties that the framework fills; `additionalConstructors` did not help.
- `checkBenevolentUnionTypes` — about 1,200 hits.
- `featureToggles.reportNestedTooWideType` — mostly inherited signatures.
- `reportPossiblyNonexistentConstantArrayOffset` — noise.
- `type_perfect.no_mixed` — about 2,200 hits; see "Why these parameters".
- `checkMissingOverrideMethodAttribute` (`#[Override]` everywhere) — the user rejected it.

The counts come from one large application. A small new repo can hit fewer, but
the decision is the user's, not drift.

## larastan options that the preset leaves off

The `laravel-project` stub turns these on. On `calebdw/phpstan-laravel`, leave out the
first one and use the names in `package-setup.md` "Queue rules".

- `parseModelCastsMethod`. Without it larastan ignores a `casts()` method with the
  docblock `@return array<string, string>`. A cast date is then a `string`. Traced in
  larastan 3.16.0 (`ModelCastHelper.php`).
- Six queue rules, for example `checkUniqueJobUniqueFor`: a unique job without
  `uniqueFor` keeps its lock when the worker dies.

## Baseline

`phpstan-baseline.neon` starts empty. The bootstrap phase doesn't pre-populate it. As the user adds code, they run `vendor/bin/phpstan analyse --generate-baseline` themselves.

When a repo needs a baseline (for example after a level raise), these practices
held up in `hihaho/phpstan.neon`:

- Split baselines by cause, one file per cause, each `includes:`d with a one-line comment. hihaho keeps `phpstan-baseline-level8.neon` for the findings that existed when the level was raised. New code is held to the level, and later rounds burn the file down folder by folder.
- Prefer an `ignoreErrors` entry with an `identifier:` and `path:`/`paths:` plus a one-line why comment over a broad message regex. When a message regex is the only option, scope it to the exact names, so a typo still fails.
- Keep `reportUnmatchedIgnoredErrors` on (the PHPStan default). Ignores then clear themselves when the code is fixed.
- Run `vendor/bin/phpstan clear-result-cache` before the final run. A stale result cache hid an unmatched ignore in hihaho.
