# PHPStan config

Every repo configures PHPStan in `phpstan.php` with `sandermuller/phpstan-preset`, and keeps a two-line `phpstan.neon.dist` that includes it. Bootstrap writes both files; audit checks that the repo uses the preset; upgrade treats both as `notify-only` (the user owns them after bootstrap).

## The stub

```neon
includes:
    - phpstan.php
```

PHPStan looks only for NEON files (`phpstan.neon`, `phpstan.neon.dist` and their dotted forms), never for `phpstan.php`, so the NEON file is required.

```php
<?php declare(strict_types=1);

use SanderMuller\PhpstanPreset\Preset;

return Preset::package()
    ->build();
```

`laravel-project` calls `Preset::app()` and turns on two hihaho rule families (see "`hihaho/phpstan-rules`" below). Every other category calls `Preset::package()`.

Always end with `->build()`. It writes the resolved config to a content-addressed file under the `tmpDir` and returns an include of that file. PHPStan keys its container cache on the hashes of its config files, so a change in what `phpstan.php` computes (a detected extension, a new route file) reaches PHPStan. A config that returns the builder without `->build()` fails with "Cannot use object of type … PHPStanConfig as array".

The preset is built on `sandermuller/phpstan-php-config`, a generic fluent builder. Its methods (`withPaths()`, `withIgnoredError()`, `withParameters()`, `withoutRules()` and so on) are in `vendor/sandermuller/phpstan-php-config/README.md`.

## What the preset sets

Both profiles:

| Setting | Value |
|---|---|
| `level` | `max` |
| `includes` | `bleedingEdge.neon`, and `phpstan-baseline.neon` when the file exists |
| `tmpDir` | `.cache/phpstan` |
| `editorUrl` | PhpStorm |
| `treatPhpDocTypesAsCertain` | `false` |
| the five `checkTooWide…` / `report…` flags | `true` (see "Why the preset sets these") |
| `ignoreErrors` | `trait.unused`; `method.internalClass` in `tests/*` |

| | `Preset::app()` | `Preset::package()` |
|---|---|---|
| `paths` (each that exists) | `app`, `config`, `database`, `routes`, `tests` | `src`, `tests`, `workbench` |
| `excludePaths` (each that exists) | `bootstrap/cache`, `.cache` | none |
| extra ignores | `staticMethod.alreadyNarrowedType`, `method.alreadyNarrowedType` in `tests/*` | none |

Each extension is configured only when `phpstan/extension-installer` loads it. The preset reads the installer's generated list, and throws when that list is empty (the plugin is not allowed in `config.allow-plugins`).

| Extension | What the preset sets | Profile |
|---|---|---|
| `phpstan/phpstan-strict-rules` | `strictRules.allRules: true` | both |
| `tomasvotruba/type-coverage` | `type_coverage` 100 for return, param, property and constant; `type_perfect` `null_over_false`, `narrow_return`, `narrow_param` | both |
| `tomasvotruba/cognitive-complexity` | `class: 80`, `function: 20` | both |
| `spaze/phpstan-disallowed-calls` | includes `disallowed-dangerous-calls.neon`, `disallowed-execution-calls.neon`, `disallowed-insecure-calls.neon` | both |
| `symplify/phpstan-rules` | all ten sets `false`, the 11 rules of "Symplify rules", `symplify.noDynamicName` ignored in `tests/*` | both |
| `larastan/larastan` | `noEnvCallsOutsideOfConfig`, `checkModelProperties`, `checkModelAppends`, `checkConfigTypes` `true`; `checkOctaneCompatibility` `false` | app |
| `larastan/larastan` | a bootstrap file that defines `LARAVEL_VERSION` when larastan does not (larastan#2480); with strict-rules, an ignore for `staticMethod.dynamicCall` on the Eloquent builder and `Request` | both |
| `phpstan/phpstan-strict-rules` with `laravel/framework` | `arrayFilter.strict` ignored in `config/app.php` and `config/database.php` (the skeleton calls `array_filter()` without a callback) | app |
| `hihaho/phpstan-rules` | `presets/facade-spy.neon` (with Mockery) and `presets/carbon-strict-mode.neon` (with `nesbot/carbon`), each when the installed version ships it | both |
| `hihaho/phpstan-rules` | `named-argument-manifest.neon` with `outputPath` `.config/named-arguments-manifest.json` (with `hihaho/rector-rules`); `routeFiles` and `routeBindingProviders` derived from `routes/` and `app/Providers/` | app |

The preset's `composer.json` refuses versions that do not work with it: larastan below 3.4, `hihaho/phpstan-rules` below 4.0, `symplify/phpstan-rules` below 14.19, Mockery below 1.6.13, and every `rector/type-perfect`.

## What a repo still owns

- **The optional extensions.** `require-dev` lists larastan (or phpstan-laravel), `symplify/phpstan-rules`, `phpstan/phpstan-phpunit`, and for `laravel-project` the hihaho and fluent-validation packages. The preset carries PHPStan itself and the rule packs of the first table.
- **Paths.** `withPaths([...])` replaces the detected paths; `withExcludePaths([...])` adds to the excludes.
- **Its own ignores**, with `withIgnoredError(identifier: ..., paths: [...])`. A NEON entry with the singular `path:` becomes `paths: [...]`, or moves to `withParameters()` as it is.
- **Overrides.** `withParameters([...])` merges: maps merge, lists append, scalars replace. `withParameters([...], replace: true)` replaces each key given, for example a derived `routeFiles` list.
- **Removing a default.** `withoutRules([...])`, `withoutIncludes([...])` and `withoutIgnoredErrors([...])`. Each throws when nothing matches, so a line goes stale loudly when the preset drops that default.
- **The opt-in hihaho rules.** See "`hihaho/phpstan-rules`" below.
- **The baseline**, see "Baseline".

Example, for a package with a looser function complexity limit and one scoped ignore:

```php
return Preset::package()
    ->withParameters([
        'cognitive_complexity' => ['function' => 30],
    ])
    ->withIgnoredError(identifier: 'argument.type', paths: ['tests/Fixtures/*'])
    ->build();
```

## Moving a repo to the preset

The upgrade phases offer this step; `phpstan.neon.dist` and `phpstan.php` are notify-only, so ask first.

1. **Bump first, with the old config in place:** `phpstan/phpstan` 2.4, `tomasvotruba/type-coverage` 2.3.6 or later, `spaze/phpstan-disallowed-calls` 4.9 or later, and, where the repo has them, `hihaho/phpstan-rules` 4.0, larastan 3.4, `symplify/phpstan-rules` 14.19 and Mockery 1.6.13. Fix or baseline what the bump alone reports. Then the comparison below shows config differences only.
2. **Save the before state:** `vendor/bin/phpstan dump-parameters --json` and `vendor/bin/phpstan analyse --error-format=json`.
3. **Require the preset**, and remove from `require-dev` the packages it requires (`phpstan/phpstan`, `phpstan/extension-installer`, strict-rules, deprecation-rules, type-coverage, cognitive-complexity, spaze). Keep a constraint that holds a package below a version the preset allows: a pilot that dropped its `tomasvotruba/cognitive-complexity: ~1.2.0` pin got 1.3.0 and 23 new errors. A caret floor at the installed version can go.
4. **Write `phpstan.php`** with the category's factory. Carry over the paths when they differ from the detected ones, every ignore (a NEON entry with the singular `path:` becomes `paths: [...]`), the parameter overrides, the hihaho opt-ins and any extra include. Drop everything in "What the preset sets", and reduce `phpstan.neon.dist` to the two-line stub. Do not carry over a `type_coverage.constant` value below 100 when the repo's PHP floor is 8.4 or higher: give every class constant a native type instead. Rector's `AddTypeToConstRector` types the constants of final classes from their value; type the rest by hand. Only a package that keeps a floor below 8.3, where class constants cannot have a type, keeps the override. Write the arrays of `withPaths`, `withExcludePaths`, `withIncludes` and `withParameters` one item per line, and nested lists with more than one item too, so each change is one line in a diff. On a Carbon app, run the `carbon-strict-mode` check first (see "`hihaho/phpstan-rules`").
5. **Compare:** `vendor/bin/phpstan clear-result-cache`, then both commands again. Expected differences: the five flags, the hihaho presets, absolute derived paths, the preset's ignores, and the generated include in `allConfigFiles`. Any other difference is a carry-over mistake; fix it before you continue.
6. **Keep it out of the archive:** add `phpstan.php export-ignore` to the `.gitattributes` managed block, and a `phpstan.php` line to `.lpv` where the repo has one. The `phpstan.yml` path filter `'**.php'` already matches the file.

## Symplify rules — sets off, rules picked by hand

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

So the preset sets all ten to `false` when `symplify/phpstan-rules` is
installed, and registers 11 rules by hand: `StringFileAbsolutePathExistsRule`,
`NoArrayMapWithArrayCallableRule`, `ForbiddenArrayMethodCallRule`,
`ForbiddenMultipleClassLikeInOneFileRule`, `NoDynamicNameRule` (ignored in
`tests/*`), `NoGlobalConstRule`, `PreventParentMethodVisibilityOverrideRule`,
`RequireUniqueEnumConstantRule`, `UppercaseConstantRule`,
`PublicStaticDataProviderRule` and `NoMissingVariableDimFetchRule`. A repo drops
one with `withoutRules([...])`. Older versions do not
know these keys: the 14.15.3 schema has only `mocks`, `ctor` and the three
return-type switches, and 14.17/14.18 do not know `modern` or `collections`,
so PHPStan rejects the config. The floor is therefore `^14.19` (see
`shared-dev-deps.md` "Symplify formatter dep"), and the preset declares a Composer
`conflict` below it. 14.19 requires
`phpstan/phpstan: ^2.3`, so it also sets the effective PHPStan floor.

Provenance: the list is `hihaho/phpstan.neon`'s, which a large application
converged on. It is NOT the reference-app intersection — `mijntp` registers no
Symplify rule at all — and it is not the package's own grouping. Changing it is a
policy decision, not drift.

`PublicStaticDataProviderRule` matches PHPUnit data-provider methods only. It is
harmless on a Pest repo (it matches nothing), so every category carries the same
list.

## PHP version — derived, never declared

Neither the preset nor a stub sets `phpVersion`. PHPStan 2's `ComposerPhpVersionFactory` reads the
project `composer.json` `require.php` constraint and derives the min/max version
range from it whenever `phpVersion` is null (the default). `require.php` is
therefore the single source of truth, and a declared `phpVersion` can only drift
from it.

Two limits worth knowing, traced in `phpstan.phar/conf/parametersSchema.neon`
(PHPStan 2.2.14): `phpVersion` accepts an int or a `{min, max}` structure, and
its accepted range tops out at `80599` — PHP 8.6 cannot be expressed yet.

Version-specific analysis is therefore a property of the floor, and the floors
are in `version-defaults.md`: `^8.5` for `laravel-project`, `^8.4` for every
package category.

## `hihaho/phpstan-rules` (laravel-project)

`laravel-project` always carries `hihaho/phpstan-rules` and
`sandermuller/laravel-fluent-validation-phpstan`. `phpstan/extension-installer`
loads both. The fluent-validation extension needs no configuration.

`Preset::app()` derives the two hihaho parameters that feed type inference:

| Parameter | Value | What it does |
|---|---|---|
| `routeFiles` | every `.php` file under `routes/`, subfolders included, minus `routes/console.php` and `routes/channels.php`, as absolute paths | Types `$this->route('x')` from controller type-hints in these route files. hihaho resolves a relative path against the working directory, so the preset writes absolute ones |
| `routeBindingProviders` | every class in `app/Providers/` | Types `$this->route('x')` from `Route::model()` / `Route::bind()` in these providers. A provider without a binding adds nothing |
| `namedArgumentManifest.outputPath` | `.config/named-arguments-manifest.json`, with the `named-argument-manifest.neon` include, when `hihaho/rector-rules` is installed | Writes the manifest that `NamedArgumentFromManifestRector` reads. The include's default namespaces are `App`, `Database\Factories` and `Tests`. See `rector-config.md` "The named-argument manifest" |

Never include `extension.neon` by hand: `phpstan/extension-installer` loads it, and
PHPStan stops on a file included twice.

Two rule families stay off in the package and in the preset, because they add
errors. The `laravel-project` stub turns both on for `App`:

| Parameter | Stub value | What it turns on |
|---|---|---|
| `unescapedHtml.namespaces` | `[App]` | A value that reaches a raw-HTML sink (a `spatie/laravel-html` content argument, a Nova `->asHtml()` closure) must be escaped or `Htmlable` |
| `swallowedException.namespaces` | `[App]` | A catch of `Throwable` or `Exception` must rethrow, report or read what it caught |

The opt-in presets `artisan-pending-command`, `final-class-mocks`,
`disallowed-str-limit` and `disallowed-file-responses` go in with
`withIncludes(['vendor/hihaho/phpstan-rules/presets/<name>.neon'])`.

`carbon-strict-mode` types Carbon's `create()` and `createFromFormat()` families as
never null. That holds only while Carbon's strict mode stays on (its default) and no
Carbon subclass sets `$createFromFormatFunction`. Before a repo moves to the
preset, search it for `useStrictMode(false)` and `'strictMode' => false`. On a hit,
remove the include with `withoutIncludes([...])`.

Rules that are on with the package defaults: `noUnsafeRequestData` (namespace
`App`, minus `App\Providers` and `App\Http\Responses`),
`unvalidatedFormRequestField`, `positionalFlagArgument` and the Eloquent `$with`
rule. `stubbedMethods`, `traitRequiresInterface`, `outlierTables`,
`unlockedLivewireIdProperty` and `inheritableSettings` are project-specific and
stay empty. `mijntp` sets `stubbedMethods` for its Faker provider.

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

The preset configures larastan only: its Larastan parameters, the bootstrap file
and the `staticMethod.dynamicCall` ignore apply when `larastan/larastan` is loaded. An app on
phpstan-laravel sets the parameters itself. They sit under `laravel:`; the
larastan names do not exist there, and PHPStan stops with `Unexpected item`:

```php
return Preset::app()
    ->withParameters([
        'laravel' => ['modelPropertyType' => true],
    ])
    ->build();
```

| larastan | phpstan-laravel |
|---|---|
| `noEnvCallsOutsideOfConfig: true` | `laravel.rules.envCallOutsideConfig: true` (the default) |
| `checkModelProperties: true` | `laravel.modelPropertyType: true` |
| `checkModelAppends: true` | `laravel.rules.modelAppends: true` (the default) |
| `checkOctaneCompatibility: false` | `laravel.rules.octaneCompatibility: false` (the default) |
| `checkConfigTypes: true` | no key: always on |

Only `modelPropertyType` differs from its default, so it is the one key an app on
phpstan-laravel sets. `Preset::package()` sets no larastan parameter, so a package
needs no change.

For a swap, follow the package's own guide,
<https://phpstan-laravel.dev/latest/migrating-from-larastan/>. It also renames the error
identifiers (`larastan.*` becomes `laravel.*`), which changes baselines and inline
ignores.

## `larastan` vs `phpstan/phpstan` exclusivity

`larastan/larastan`, `calebdw/phpstan-laravel` and `sandermuller/phpstan-preset` all require `phpstan/phpstan`. A Laravel-aware repo has exactly one of larastan and phpstan-laravel, never both. No category lists bare `phpstan/phpstan` in `require-dev` any more: the preset brings it. `phpstan-extension` keeps `phpstan/phpstan: ^2` in `require`, because the extension needs PHPStan at runtime.

Phase files spell this out — never `composer require` larastan and phpstan-laravel in the same call.

## Why the preset sets these

- `level: max` — strictest type-checking.
- `bleedingEdge` — opt into upcoming-default behaviour.
- `treatPhpDocTypesAsCertain: false` — a PHPDoc type is a claim, not a guarantee; PHPStan then does not report a check that only the PHPDoc makes redundant.
- `trait.unused` ignored, and `method.internalClass` ignored in `tests/*` — Pest's expectation API is marked `@internal` but is the API tests use.
- `strictRules.allRules: true` — enables all strict-rules extension checks.
- `type_coverage` at 100% everywhere, constants included. Both reference apps run `constant: 100`; the earlier `constant: 0` in this canon was looser than either of them. No `declare` key: type-coverage 2.5.1 deprecates it with no effect, and Pint's `declare_strict_types` rule enforces `declare(strict_types=1)` instead.
- `type_perfect` — `null_over_false`, `narrow_return` and `narrow_param`. `no_mixed` stays OFF: it rejects every `mixed`, including the ones a framework or PSR interface forces on an implementer, which is the workability line. Both reference apps run all three narrowing flags off, but they are large legacy codebases; a repo starting clean holds the stricter line.
- `checkTooWideReturnTypesInProtectedAndPublicMethods`, `checkTooWideParameterOutInProtectedAndPublicMethods`, `checkTooWideThrowTypesInProtectedAndPublicMethods`, `reportAlwaysTrueInLastCondition`, `reportAnyTypeWideningInVarTag` — PHPStan sets all five `false` in `conf/config.neon`, no level turns them on, and `phpstan-strict-rules` does not set them (traced in PHPStan 2.3.3 and strict-rules `rules.neon`). All five are in the schema from PHPStan 2.2.0. `hihaho/phpstan.neon` turned them on in Oct 2026; the too-wide-return check found 0 hits there, so it is cheap to start with. `reportMaybesInPropertyPhpDocTypes` is not listed: `phpstan-strict-rules` already sets it `true`.
- `type_perfect.narrow_return` — PHPStan 2.3.2 crashes in this rule on `return once(fn ...)`. The fix (phpstan/phpstan-src#6852) shipped in 2.3.3. If a repo resolves a version below 2.3.3, run `composer update phpstan/phpstan`; do not turn the flag off.
- `cognitive_complexity` — defaults are loose (`class: 80, function: 20`); tighten per repo as the codebase tolerates.
- `spaze/phpstan-disallowed-calls` — the preset includes its dangerous, execution and insecure call sets: exec-family functions, weak hash functions and other unsafe calls. A repo that needs one of those calls ignores the error with `withIgnoredError()`, scoped to the file.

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

`build()` adds one small file to `.cache/phpstan/phpstan-php-config/` for each
distinct resolved config. Nothing prunes these files; deleting the directory is
safe at any time, and the next run writes the file it needs again.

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

## Baseline

`phpstan-baseline.neon` starts empty. The bootstrap phase doesn't pre-populate it. As the user adds code, they run `vendor/bin/phpstan analyse --generate-baseline` themselves.

When a repo needs a baseline (for example after a level raise), these practices
held up in `hihaho/phpstan.neon`:

- Split baselines by cause, one file per cause, each added with `withIncludes()` and a one-line comment. hihaho keeps `phpstan-baseline-level8.neon` for the findings that existed when the level was raised. New code is held to the level, and later rounds burn the file down folder by folder.
- Prefer `withIgnoredError()` with an `identifier` and `paths` plus a one-line why comment over a broad message regex. When a message regex is the only option, scope it to the exact names, so a typo still fails.
- Keep `reportUnmatchedIgnoredErrors` on (the PHPStan default). Ignores then clear themselves when the code is fixed.
- Run `vendor/bin/phpstan clear-result-cache` before the final run. A stale result cache hid an unmatched ignore in hihaho.
